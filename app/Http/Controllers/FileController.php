<?php

namespace App\Http\Controllers;

use App\Models\ActivityFile;
use App\Models\AttendanceFile;
use App\Models\DailyTaskFile;
use App\Models\RequestFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileController extends Controller
{
    public function attendance(Request $request, AttendanceFile $file)
    {
        $this->authorizeAttendance($request, $file);
        return $this->serve($file->getAttribute('type') ?? 'file', $file->path, $file->original_name, $file->mime, $file->getAttributes()['url'] ?? null);
    }

    public function activity(Request $request, ActivityFile $file)
    {
        $this->authorizeActivity($request, $file);
        return $this->serve($file->getAttribute('type') ?? 'file', $file->path, $file->original_name, $file->mime, $file->getAttributes()['url'] ?? null);
    }

    public function request(Request $request, RequestFile $file)
    {
        $this->authorizeRequest($request, $file);
        return $this->serve($file->getAttribute('type') ?? 'file', $file->path, $file->original_name, $file->mime, $file->getAttributes()['url'] ?? null);
    }

    public function dailyTask(Request $request, DailyTaskFile $file)
    {
        $this->authorizeDailyTask($request, $file);
        return $this->serve($file->getAttribute('type') ?? 'file', $file->path, $file->original_name, $file->mime, $file->getAttributes()['url'] ?? null);
    }

    private function serve(string $type, ?string $path, ?string $name, ?string $mime, ?string $url)
    {
        if ($type === 'link') {
            abort_unless($url, 404);
            return redirect()->away($url);
        }
        abort_unless($path, 404);
        return $this->stream($path, $name ?? 'file', $mime ?? 'application/octet-stream');
    }

    private function stream(string $path, string $name, string $mime): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($name) . '"',
        ]);
    }

    private function authorizeAttendance(Request $request, AttendanceFile $file): void
    {
        $user = $request->user();
        $attendance = $file->attendance()->with('project')->first();
        abort_unless($attendance, 404);

        $allowed = $user->is_super_admin
            || $attendance->user_id === $user->id
            || in_array($user->roleInProject($attendance->project), ['admin_proyek', 'supervisor'], true);

        abort_unless($allowed, 403);
    }

    private function authorizeActivity(Request $request, ActivityFile $file): void
    {
        $user = $request->user();
        $activity = $file->activity()->with('project')->first();
        abort_unless($activity, 404);

        $allowed = $user->is_super_admin || $user->isMemberOf($activity->project);
        abort_unless($allowed, 403);
    }

    private function authorizeRequest(Request $request, RequestFile $file): void
    {
        $user = $request->user();
        $req = $file->request()->with('project')->first();
        abort_unless($req, 404);

        $allowed = $user->is_super_admin
            || $req->user_id === $user->id
            || in_array($user->roleInProject($req->project), ['admin_proyek', 'supervisor'], true);

        abort_unless($allowed, 403);
    }

    private function authorizeDailyTask(Request $request, DailyTaskFile $file): void
    {
        $user = $request->user();
        $task = $file->task()->with('project')->first();
        abort_unless($task, 404);

        /* Owner + supervisor/admin di proyek + super admin. */
        $allowed = $user->is_super_admin
            || $task->user_id === $user->id
            || in_array($user->roleInProject($task->project), ['admin_proyek', 'supervisor'], true);

        abort_unless($allowed, 403);
    }
}
