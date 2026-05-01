<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CheckRequest;
use App\Models\Attendance;
use App\Models\AttendanceFile;
use App\Models\Project;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request, Project $project): Response
    {
        $user  = $request->user();
        $role  = $user->effectiveRoleInProject($project);
        $month = $request->string('month', today()->format('Y-m'))->toString();

        [$year, $m] = explode('-', $month);
        $start = Carbon::create((int) $year, (int) $m, 1)->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        $query = Attendance::with(['user:id,name,avatar_path', 'files'])
            ->where('project_id', $project->id)
            ->whereBetween('date', [$start, $end]);

        if (! $user->is_super_admin && ! in_array($role, ['admin_proyek', 'supervisor'], true)) {
            $query->where('user_id', $user->id);
        }

        $items = $query->orderByDesc('date')->orderBy('user_id')->paginate(30)->withQueryString();

        return Inertia::render('Attendance/Index', [
            'attendances' => $items,
            'filters'     => ['month' => $month],
            'role'        => $role,
        ]);
    }

    public function checkInForm(Request $request, Project $project): Response
    {
        return Inertia::render('Attendance/CheckIn', [
            'mode'     => 'in',
            'existing' => $this->todayAttendance($request->user()->id, $project->id)?->only(['id', 'check_in_at', 'check_out_at']),
        ]);
    }

    public function checkOutForm(Request $request, Project $project): Response
    {
        return Inertia::render('Attendance/CheckIn', [
            'mode'     => 'out',
            'existing' => $this->todayAttendance($request->user()->id, $project->id)?->only(['id', 'check_in_at', 'check_out_at']),
        ]);
    }

    public function checkIn(CheckRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $existing = $this->todayAttendance($user->id, $project->id);

        if ($existing && $existing->check_in_at) {
            return back()->with('error', 'Anda sudah check-in hari ini di proyek ini.');
        }

        $lat = (float) $request->validated('latitude');
        $lng = (float) $request->validated('longitude');
        $distance = $project->distanceMetersTo($lat, $lng);
        $outOfRange = $distance !== null && $distance > $project->radius_m;

        DB::transaction(function () use ($request, $user, $project, $lat, $lng, $existing, $distance, $outOfRange) {
            $attendance = $existing ?? new Attendance([
                'user_id'    => $user->id,
                'project_id' => $project->id,
                'date'       => today(),
                'created_by' => $user->id,
            ]);

            $attendance->fill([
                'check_in_at'           => now(),
                'check_in_lat'          => $lat,
                'check_in_lng'          => $lng,
                'check_in_out_of_range' => $outOfRange,
                'check_in_distance_m'   => $distance,
                'status'                => AttendanceStatus::Present->value,
            ])->save();

            $this->savePhoto($request->file('photo'), $attendance, 'selfie_in');

            if ($outOfRange) {
                NotificationService::pushMany(
                    $project->supervisors()->get(),
                    'attendance.out_of_range',
                    'Check-in di luar radius',
                    "{$user->name} check-in di luar radius proyek {$project->name} (jarak {$distance} m).",
                    route('attendance.index', $project)
                );
            }
        });

        $this->bustDashboardCache($project);

        return redirect()->route('project.dashboard', $project)
            ->with('success', $outOfRange
                ? "Check-in tercatat, namun di luar radius ({$distance} m). Menunggu review supervisor."
                : 'Check-in berhasil. Selamat bekerja!');
    }

    public function checkOut(CheckRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $attendance = $this->todayAttendance($user->id, $project->id);

        if (! $attendance || ! $attendance->check_in_at) {
            return back()->with('error', 'Anda belum check-in hari ini. Tidak bisa check-out.');
        }

        if ($attendance->check_out_at) {
            return back()->with('error', 'Anda sudah check-out hari ini.');
        }

        $lat = (float) $request->validated('latitude');
        $lng = (float) $request->validated('longitude');
        $distance = $project->distanceMetersTo($lat, $lng);
        $outOfRange = $distance !== null && $distance > $project->radius_m;

        DB::transaction(function () use ($request, $attendance, $lat, $lng, $distance, $outOfRange) {
            $minutes = (int) $attendance->check_in_at->diffInMinutes(now());

            $attendance->fill([
                'check_out_at'           => now(),
                'check_out_lat'          => $lat,
                'check_out_lng'          => $lng,
                'check_out_out_of_range' => $outOfRange,
                'check_out_distance_m'   => $distance,
                'work_minutes'           => $minutes,
            ])->save();

            $this->savePhoto($request->file('photo'), $attendance, 'selfie_out');
        });

        $this->bustDashboardCache($project);

        return redirect()->route('project.dashboard', $project)
            ->with('success', 'Check-out berhasil. Total kerja: ' . $this->fmt($attendance->fresh()->work_minutes));
    }

    private function todayAttendance(int $userId, int $projectId): ?Attendance
    {
        return Attendance::where('user_id', $userId)
            ->where('project_id', $projectId)
            ->whereDate('date', today())
            ->first();
    }

    private function savePhoto($file, Attendance $attendance, string $kind): AttendanceFile
    {
        $name = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("attendance/{$attendance->id}", $name, 'local');

        return AttendanceFile::create([
            'attendance_id' => $attendance->id,
            'kind'          => $kind,
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime'          => $file->getMimeType(),
            'size_bytes'    => $file->getSize(),
        ]);
    }

    private function bustDashboardCache(Project $project): void
    {
        foreach (['day', 'week', 'month'] as $period) {
            Cache::forget("proj:{$project->id}:dash:mgr:{$period}:" . today()->toDateString());
        }
        Cache::forget('admin:dashboard:' . today()->toDateString());
    }

    private function fmt(?int $minutes): string
    {
        if (! $minutes) return '-';
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return ($h > 0 ? "{$h} jam " : '') . "{$m} menit";
    }
}
