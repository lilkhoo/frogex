<?php

namespace App\Http\Controllers\DailyTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\DailyTask\AttachDailyTaskLinkRequest;
use App\Http\Requests\DailyTask\StoreDailyTaskRequest;
use App\Http\Requests\DailyTask\UpdateDailyTaskRequest;
use App\Http\Requests\DailyTask\UploadDailyTaskFileRequest;
use App\Models\DailyTask;
use App\Models\DailyTaskFile;
use App\Models\Project;
use App\Services\DailyTaskService;
use App\Services\LinkAttachmentValidator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daily Tasks personal — checklist harian milik user yg login di proyek aktif.
 * Renew daily: tiap hari slate kosong, user input task baru.
 *
 * Akses: semua role di project (project.access middleware sudah jalan di group route).
 * User hanya boleh CRUD task miliknya sendiri.
 *
 * Attachment: tiap task dapat punya 0..n attachment (file foto/dokumen atau link URL),
 * mengikuti pattern ActivityFile (BRD FR-004).
 */
class DailyTaskController extends Controller
{
    public function index(Request $request, Project $project, DailyTaskService $svc): Response
    {
        $user = $request->user();

        $date = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())->startOfDay()
            : today();

        $isToday = $date->isSameDay(today());

        /* Daftar task user pada $date — eager load attachments dgn select hemat */
        $tasks = DailyTask::forUser($user->id)
            ->forProject($project->id)
            ->forDate($date)
            ->with(['files' => function ($q) {
                $q->select(
                    'id', 'daily_task_id', 'uploaded_by', 'type',
                    'path', 'url', 'label', 'original_name', 'mime', 'size_bytes', 'note', 'created_at'
                );
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'is_done', 'sort_order', 'done_at', 'created_at']);

        $personal     = $svc->userStats($user, $project, $date);
        $team         = $svc->projectStats($project, $date);
        $memberStats  = $svc->projectMemberStats($project, $date);
        $personalTrend = $svc->trend($project, $user, today());
        $teamTrend     = $svc->trend($project, null, today());

        $role = $user->effectiveRoleInProject($project);
        $isManager = in_array($role, ['admin_proyek', 'supervisor', 'super_admin'], true);

        return Inertia::render('Tasks/DailyTasks', [
            'project'        => $project->only(['id', 'name']),
            'role'           => $role,
            'isManager'      => $isManager,
            'date'           => $date->toDateString(),
            'is_today'       => $isToday,
            'tasks'          => $tasks,
            'personal'       => $personal,
            'team'           => $team,
            'member_stats'   => $memberStats,
            'personal_trend' => $personalTrend,
            'team_trend'     => $teamTrend,
        ]);
    }

    public function store(StoreDailyTaskRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $date = isset($data['date']) ? Carbon::parse($data['date'])->startOfDay() : today();

        DB::transaction(function () use ($user, $project, $date, $data) {
            $maxSort = (int) DailyTask::forUser($user->id)
                ->forProject($project->id)
                ->forDate($date)
                ->max('sort_order');

            DailyTask::create([
                'user_id'    => $user->id,
                'project_id' => $project->id,
                'date'       => $date->toDateString(),
                'title'      => $data['title'],
                'is_done'    => false,
                'sort_order' => $maxSort + 1,
            ]);
        });

        return back()->with('success', 'Task harian ditambahkan.');
    }

    public function update(UpdateDailyTaskRequest $request, Project $project, DailyTask $daily_task): RedirectResponse
    {
        $this->authorizeOwnership($request, $project, $daily_task);

        $daily_task->update($request->validated());

        return back()->with('success', 'Task diperbarui.');
    }

    public function toggle(Request $request, Project $project, DailyTask $daily_task): RedirectResponse
    {
        $this->authorizeOwnership($request, $project, $daily_task);

        $daily_task->is_done = ! $daily_task->is_done;
        $daily_task->done_at = $daily_task->is_done ? now() : null;
        $daily_task->save();

        return back()->with('success', $daily_task->is_done ? 'Task ditandai selesai.' : 'Task dibuka kembali.');
    }

    public function destroy(Request $request, Project $project, DailyTask $daily_task): RedirectResponse
    {
        $this->authorizeOwnership($request, $project, $daily_task);

        $daily_task->delete();

        return back()->with('success', 'Task dihapus.');
    }

    /* ====================== Attachments ====================== */

    public function uploadFile(UploadDailyTaskFileRequest $request, Project $project, DailyTask $daily_task): RedirectResponse
    {
        $this->authorizeAttachment($request, $project, $daily_task);

        $file = $request->file('file');
        $name = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("daily-task/{$daily_task->id}", $name, 'local');

        DailyTaskFile::create([
            'daily_task_id' => $daily_task->id,
            'uploaded_by'   => $request->user()->id,
            'type'          => 'file',
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime'          => $file->getMimeType(),
            'size_bytes'    => $file->getSize(),
            'note'          => $request->validated()['note'] ?? null,
        ]);

        return back()->with('success', 'Attachment diunggah.');
    }

    public function attachLink(
        AttachDailyTaskLinkRequest $request,
        Project $project,
        DailyTask $daily_task,
        LinkAttachmentValidator $validator,
    ): RedirectResponse {
        $this->authorizeAttachment($request, $project, $daily_task);

        if (! config('movadone.features.link_attachment', true)) {
            return back()->with('error', 'Fitur lampiran link belum aktif.');
        }

        $data  = $request->validated();
        $check = $validator->validate($data['url']);
        if (! $check['valid']) {
            return back()->withErrors(['url' => $check['error']]);
        }

        DailyTaskFile::create([
            'daily_task_id' => $daily_task->id,
            'uploaded_by'   => $request->user()->id,
            'type'          => 'link',
            'url'           => $check['normalized'],
            'label'         => $data['label'] ?? null,
            'note'          => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Link attachment ditambahkan.');
    }

    public function deleteFile(Request $request, Project $project, DailyTask $daily_task, DailyTaskFile $file): RedirectResponse
    {
        $this->authorizeAttachment($request, $project, $daily_task);
        abort_unless($file->daily_task_id === $daily_task->id, 404);

        /* Pemilik file atau pemilik task yg sama (sama user) bisa hapus.
         * Catatan: ownership task sudah dijamin authorizeAttachment(). */
        $isLink = ($file->getAttribute('type') ?? 'file') === 'link';
        if (! $isLink && $file->path) {
            Storage::disk('local')->delete($file->path);
        }

        $file->delete();

        return back()->with('success', 'Attachment dihapus.');
    }

    /* ====================== Guards ====================== */

    private function authorizeOwnership(Request $request, Project $project, DailyTask $task): void
    {
        if ($task->project_id !== $project->id) {
            abort(404);
        }
        if ($task->user_id !== $request->user()->id) {
            abort(403, 'Task ini bukan milik Anda.');
        }
        if (Carbon::parse($task->date)->isBefore(today())) {
            abort(403, 'Task tanggal lampau tidak dapat diubah.');
        }
    }

    /**
     * Untuk attachment: izinkan operasi pada tanggal hari ini saja (sama dgn task itu sendiri).
     * Owner = pemilik task. Pemilik task tanggal lampau tidak boleh menambah attachment.
     */
    private function authorizeAttachment(Request $request, Project $project, DailyTask $task): void
    {
        $this->authorizeOwnership($request, $project, $task);
    }
}
