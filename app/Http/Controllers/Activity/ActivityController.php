<?php

namespace App\Http\Controllers\Activity;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\AttachLinkRequest;
use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\StoreTaskRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Http\Requests\Activity\UpdateProgressRequest;
use App\Http\Requests\Activity\UpdateTaskRequest;
use App\Http\Requests\Activity\UploadFileRequest;
use App\Models\Activity;
use App\Models\ActivityFile;
use App\Models\ActivityLog;
use App\Models\ActivityTask;
use App\Models\Project;
use App\Services\LinkAttachmentValidator;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request, Project $project): Response
    {
        $user = $request->user();
        $role = $user->effectiveRoleInProject($project);
        $status = $request->string('status')->toString();
        $assignee = $request->integer('assignee');

        $query = Activity::with(['assignee:id,name,avatar_path', 'creator:id,name'])
            ->where('project_id', $project->id);

        if ($role === 'karyawan') {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)
                  ->orWhere('created_by', $user->id);
            });
        }

        if ($status) $query->where('status', $status);
        if ($assignee) $query->where('assigned_to', $assignee);

        $items = $query->orderByRaw("FIELD(status,'in_progress','planned','delayed','completed')")
            ->orderBy('target_date')
            ->paginate(20)
            ->withQueryString();

        // Filter assignee tetap include user nonaktif yg punya tugas historis,
        // tapi forward-looking pilihan assign hanya yg aktif.
        $members = $project->users()
            ->where('users.is_active', true)
            ->select('users.id', 'users.name')
            ->orderBy('users.name')
            ->get();

        return Inertia::render('Activities/Index', [
            'activities' => $items,
            'filters'    => ['status' => $status, 'assignee' => $assignee],
            'members'    => $members,
            'role'       => $role,
        ]);
    }

    public function create(Project $project): Response
    {
        $members = $project->users()
            ->where('users.is_active', true)
            ->select('users.id', 'users.name')
            ->orderBy('users.name')
            ->get();

        return Inertia::render('Activities/Form', [
            'mode'     => 'create',
            'activity' => null,
            'members'  => $members,
        ]);
    }

    public function store(StoreActivityRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $activity = DB::transaction(function () use ($project, $user, $data) {
            $activity = Activity::create([
                ...$data,
                'project_id' => $project->id,
                'created_by' => $user->id,
                'status'     => ActivityStatus::Planned->value,
                'progress'   => 0,
            ]);

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $user->id,
                'action'      => 'created',
                'note'        => 'Aktivitas dibuat',
            ]);

            if ($activity->assigned_to && $activity->assigned_to !== $user->id) {
                NotificationService::push(
                    $activity->assigned_to,
                    'activity.assigned',
                    'Aktivitas baru ditugaskan',
                    "{$user->name} menugaskan: {$activity->title}",
                    route('activities.show', [$project, $activity]),
                );
            }

            return $activity;
        });

        $this->bustDashboardCache($project);

        return redirect()->route('activities.show', [$project, $activity])
            ->with('success', 'Aktivitas berhasil dibuat.');
    }

    public function show(Project $project, Activity $activity): Response
    {
        abort_unless($activity->project_id === $project->id, 404);

        $activity->load([
            'creator:id,name,avatar_path',
            'assignee:id,name,avatar_path',
            'files.uploader:id,name',
            'logs.user:id,name',
            'tasks.completer:id,name',
        ]);

        // Forward-looking pilihan re-assign: aktif saja.
        // Tapi current assignee (jika sudah nonaktif) tetap di-include supaya
        // dropdown tidak menghapus pilihan yang sudah tersimpan.
        $members = $project->users()
            ->where(function ($w) use ($activity) {
                $w->where('users.is_active', true);
                if ($activity->assigned_to) {
                    $w->orWhere('users.id', $activity->assigned_to);
                }
            })
            ->select('users.id', 'users.name', 'users.is_active')
            ->orderBy('users.name')
            ->get();

        return Inertia::render('Activities/Show', [
            'activity' => $activity,
            'members'  => $members,
        ]);
    }

    public function update(UpdateActivityRequest $request, Project $project, Activity $activity): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id, 404);
        $user = $request->user();

        if ($activity->status === ActivityStatus::Completed->value) {
            return back()->with('error', 'Aktivitas yang sudah selesai tidak dapat diubah judul/deskripsinya.');
        }

        $data = $request->validated();

        DB::transaction(function () use ($activity, $user, $data) {
            $changes = [];
            foreach ($data as $key => $value) {
                if ((string) $activity->$key !== (string) $value) {
                    $changes[$key] = ['from' => $activity->$key, 'to' => $value];
                }
            }
            $activity->fill($data)->save();

            if (! empty($changes)) {
                ActivityLog::create([
                    'activity_id' => $activity->id,
                    'user_id'     => $user->id,
                    'action'      => 'updated',
                    'note'        => 'Field diperbarui: ' . implode(', ', array_keys($changes)),
                ]);
            }
        });

        return back()->with('success', 'Aktivitas berhasil diperbarui.');
    }

    public function updateProgress(UpdateProgressRequest $request, Project $project, Activity $activity): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id, 404);
        $user = $request->user();
        $data = $request->validated();

        if ($data['progress'] < $activity->progress && empty($data['note'])) {
            return back()->withErrors(['note' => 'Mengurangi progres wajib disertai alasan tertulis.']);
        }

        if ($data['progress'] === 100 && $activity->files()->count() === 0) {
            return back()->withErrors(['progress' => 'Aktivitas hanya bisa diselesaikan setelah ada minimal 1 attachment dokumentasi.']);
        }

        DB::transaction(function () use ($activity, $user, $data) {
            $oldProgress = $activity->progress;
            $oldStatus   = $activity->status;
            $newStatus   = ActivityStatus::fromProgress($data['progress'])->value;

            $activity->fill([
                'progress'     => $data['progress'],
                'status'       => $newStatus,
                'completed_at' => $newStatus === ActivityStatus::Completed->value ? now() : null,
            ])->save();

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $user->id,
                'action'      => 'progress_updated',
                'from_value'  => (string) $oldProgress,
                'to_value'    => (string) $data['progress'],
                'note'        => $data['note'] ?? null,
            ]);

            if ($oldStatus !== $newStatus) {
                ActivityLog::create([
                    'activity_id' => $activity->id,
                    'user_id'     => $user->id,
                    'action'      => $newStatus === ActivityStatus::Completed->value ? 'completed' : 'status_changed',
                    'from_value'  => $oldStatus,
                    'to_value'    => $newStatus,
                ]);
            }
        });

        $this->bustDashboardCache($project);

        return back()->with('success', 'Progres berhasil diperbarui.');
    }

    public function uploadFile(UploadFileRequest $request, Project $project, Activity $activity): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id, 404);
        $user = $request->user();

        $file = $request->file('file');
        $name = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("activity/{$activity->id}", $name, 'local');

        ActivityFile::create([
            'activity_id'   => $activity->id,
            'uploaded_by'   => $user->id,
            'kind'          => $activity->status === ActivityStatus::Completed->value ? 'completion' : 'progress',
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime'          => $file->getMimeType(),
            'size_bytes'    => $file->getSize(),
            'note'          => $request->validated('note'),
        ]);

        ActivityLog::create([
            'activity_id' => $activity->id,
            'user_id'     => $user->id,
            'action'      => 'attachment_added',
            'to_value'    => $file->getClientOriginalName(),
            'note'        => $request->validated('note'),
        ]);

        return back()->with('success', 'Dokumentasi berhasil diunggah.');
    }

    /* ===========================================================
     |  Subtask checklist — pengganti slider progress manual.
     |  Progress aktivitas = (jumlah subtask selesai / total subtask) × 100
     |  =========================================================== */

    public function storeTask(StoreTaskRequest $request, Project $project, Activity $activity): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id, 404);
        if ($activity->status === ActivityStatus::Completed->value) {
            return back()->with('error', 'Aktivitas sudah selesai. Tidak bisa menambah subtask baru.');
        }

        $user  = $request->user();
        $title = $request->validated('title');

        DB::transaction(function () use ($activity, $user, $title) {
            $nextOrder = (int) $activity->tasks()->max('sort_order') + 1;

            $task = ActivityTask::create([
                'activity_id' => $activity->id,
                'title'       => $title,
                'is_done'     => false,
                'sort_order'  => $nextOrder,
                'created_by'  => $user->id,
            ]);

            $activity->recalculateProgress();

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $user->id,
                'action'      => 'task_added',
                'to_value'    => $task->title,
            ]);
        });

        return back()->with('success', 'Subtask ditambahkan.');
    }

    public function updateTask(UpdateTaskRequest $request, Project $project, Activity $activity, ActivityTask $task): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id && $task->activity_id === $activity->id, 404);

        $user = $request->user();
        $newTitle = $request->validated('title');

        if ($task->title === $newTitle) {
            return back();
        }

        DB::transaction(function () use ($task, $user, $newTitle) {
            $old = $task->title;
            $task->update(['title' => $newTitle]);

            ActivityLog::create([
                'activity_id' => $task->activity_id,
                'user_id'     => $user->id,
                'action'      => 'task_renamed',
                'from_value'  => $old,
                'to_value'    => $newTitle,
            ]);
        });

        return back()->with('success', 'Subtask diperbarui.');
    }

    /**
     * Centang / buka kembali subtask. Progress aktivitas otomatis terhitung.
     * Aturan: aktivitas hanya bisa "selesai" (100%) jika ada minimal 1 attachment.
     */
    public function toggleTask(Request $request, Project $project, Activity $activity, ActivityTask $task): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id && $task->activity_id === $activity->id, 404);

        $user = $request->user();
        $newDone = ! $task->is_done;

        // Cek aturan: jika dengan centang ini activity akan jadi 100%, wajib ada attachment
        if ($newDone) {
            $remainingUndone = $activity->tasks()
                ->where('is_done', false)
                ->where('id', '!=', $task->id)
                ->count();

            $willBeComplete = $remainingUndone === 0;
            if ($willBeComplete && $activity->files()->count() === 0) {
                return back()->with(
                    'error',
                    'Aktivitas hanya bisa diselesaikan setelah ada minimal 1 attachment dokumentasi. Unggah file atau paste link dulu, baru centang subtask terakhir.'
                );
            }
        }

        DB::transaction(function () use ($task, $user, $newDone, $activity) {
            $task->fill([
                'is_done' => $newDone,
                'done_by' => $newDone ? $user->id : null,
                'done_at' => $newDone ? now() : null,
            ])->save();

            $result = $activity->recalculateProgress();

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $user->id,
                'action'      => $newDone ? 'task_completed' : 'task_reopened',
                'to_value'    => $task->title,
                'note'        => "Progress: {$result['old_percent']}% → {$result['percent']}% ({$result['done']}/{$result['total']})",
            ]);

            if (($result['old_status'] ?? null) !== ($result['new_status'] ?? null)) {
                ActivityLog::create([
                    'activity_id' => $activity->id,
                    'user_id'     => $user->id,
                    'action'      => $result['new_status'] === ActivityStatus::Completed->value ? 'completed' : 'status_changed',
                    'from_value'  => $result['old_status'],
                    'to_value'    => $result['new_status'],
                ]);
            }
        });

        $this->bustDashboardCache($project);

        return back()->with('success', $newDone ? 'Subtask selesai.' : 'Subtask dibuka kembali.');
    }

    public function destroyTask(Request $request, Project $project, Activity $activity, ActivityTask $task): RedirectResponse
    {
        abort_unless($activity->project_id === $project->id && $task->activity_id === $activity->id, 404);
        if ($activity->status === ActivityStatus::Completed->value) {
            return back()->with('error', 'Aktivitas yang sudah selesai tidak bisa diubah subtask-nya.');
        }

        $user = $request->user();
        $title = $task->title;

        DB::transaction(function () use ($task, $user, $title, $activity) {
            $task->delete();
            $activity->recalculateProgress();

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $user->id,
                'action'      => 'task_removed',
                'from_value'  => $title,
            ]);
        });

        $this->bustDashboardCache($project);

        return back()->with('success', 'Subtask dihapus.');
    }

    /**
     * BRD FR-004: tambahkan attachment berbentuk LINK (URL) — alternatif upload file.
     * Endpoint terpisah agar endpoint upload lama tidak berubah signature.
     */
    public function attachLink(
        AttachLinkRequest $request,
        Project $project,
        Activity $activity,
        LinkAttachmentValidator $validator,
    ): RedirectResponse {
        abort_unless($activity->project_id === $project->id, 404);
        if (! config('movadone.features.link_attachment')) {
            return back()->with('error', 'Fitur lampiran link belum aktif.');
        }

        $user = $request->user();
        $data = $request->validated();

        $check = $validator->validate($data['url']);
        if (! $check['valid']) {
            return back()->withErrors(['url' => $check['error']]);
        }

        DB::transaction(function () use ($activity, $user, $check, $data) {
            ActivityFile::create([
                'activity_id'   => $activity->id,
                'uploaded_by'   => $user->id,
                'kind'          => $activity->status === ActivityStatus::Completed->value ? 'completion' : 'progress',
                'type'          => 'link',
                'url'           => $check['normalized'],
                'label'         => $data['label'] ?? null,
                'note'          => $data['note'] ?? null,
            ]);

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $user->id,
                'action'      => 'attachment_added',
                'to_value'    => $data['label'] ?? $check['normalized'],
                'note'        => 'Link: ' . $check['normalized'] . ($data['note'] ?? ''),
            ]);
        });

        return back()->with('success', 'Link dokumentasi berhasil ditambahkan.');
    }

    public function deleteFile(Request $request, Project $project, Activity $activity, ActivityFile $file): RedirectResponse
    {
        abort_unless(
            $activity->project_id === $project->id && $file->activity_id === $activity->id,
            404
        );
        $user = $request->user();
        $role = $user->effectiveRoleInProject($project);

        $allowed = $file->uploaded_by === $user->id
            || in_array($role, ['admin_proyek', 'supervisor', 'super_admin'], true);
        abort_unless($allowed, 403);

        $isLink = ($file->getAttribute('type') ?? 'file') === 'link';
        if (! $isLink && $file->path) {
            Storage::disk('local')->delete($file->path);
        }

        ActivityLog::create([
            'activity_id' => $activity->id,
            'user_id'     => $user->id,
            'action'      => 'attachment_removed',
            'from_value'  => $isLink ? ($file->label ?: $file->getAttributes()['url'] ?? 'Link') : $file->original_name,
        ]);

        $file->delete();

        return back()->with('success', 'Attachment dihapus.');
    }

    private function bustDashboardCache(Project $project): void
    {
        foreach (['day', 'week', 'month'] as $period) {
            Cache::forget("proj:{$project->id}:dash:mgr:{$period}:" . today()->toDateString());
        }
        Cache::forget('admin:dashboard:' . today()->toDateString());
    }
}
