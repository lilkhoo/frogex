<?php

namespace App\Http\Controllers\Activity;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Http\Requests\Activity\UpdateProgressRequest;
use App\Http\Requests\Activity\UploadFileRequest;
use App\Models\Activity;
use App\Models\ActivityFile;
use App\Models\ActivityLog;
use App\Models\Project;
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

        $members = $project->users()->select('users.id', 'users.name')->orderBy('users.name')->get();

        return Inertia::render('Activities/Index', [
            'activities' => $items,
            'filters'    => ['status' => $status, 'assignee' => $assignee],
            'members'    => $members,
            'role'       => $role,
        ]);
    }

    public function create(Project $project): Response
    {
        $members = $project->users()->select('users.id', 'users.name')->orderBy('users.name')->get();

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
        ]);

        $members = $project->users()->select('users.id', 'users.name')->orderBy('users.name')->get();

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

        Storage::disk('local')->delete($file->path);

        ActivityLog::create([
            'activity_id' => $activity->id,
            'user_id'     => $user->id,
            'action'      => 'attachment_removed',
            'from_value'  => $file->original_name,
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
