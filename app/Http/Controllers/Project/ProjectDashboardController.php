<?php

namespace App\Http\Controllers\Project;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\ManualRequestStatus;
use App\Enums\ProjectRole;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\ManualRequest;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class ProjectDashboardController extends Controller
{
    public function show(Request $request, Project $project): Response
    {
        $user   = $request->user();
        $role   = $user->effectiveRoleInProject($project);
        $today  = today();
        $period = $request->string('period', 'week')->toString();

        [$periodStart, $periodEnd] = $this->resolvePeriod($period);

        if ($role === 'super_admin' || in_array($role, ProjectRole::managerRoles(), true)) {
            return $this->managerView($project, $role, $today, $periodStart, $periodEnd, $period);
        }

        return $this->employeeView($project, $user, $today, $periodStart, $periodEnd, $period);
    }

    /** Dashboard Karyawan (mockup 10.1) — semua agregat dalam <=4 query */
    private function employeeView(Project $project, User $user, Carbon $today, Carbon $start, Carbon $end, string $period): Response
    {
        /* (1) attendance period — single query, derive today + summary + recent dari koleksi */
        $attendances = Attendance::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->whereBetween('date', [$start->copy()->subDays(60)->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->get([
                'id', 'date', 'status', 'check_in_at', 'check_out_at',
                'check_in_out_of_range', 'check_out_out_of_range',
                'check_in_distance_m', 'check_out_distance_m', 'work_minutes',
            ]);

        $todayAttendance = $attendances->first(fn ($a) => $a->date->isSameDay($today));

        $periodAttendances = $attendances->filter(
            fn ($a) => $a->date->between($start, $end)
        );

        $workStart = $project->work_start;
        $summary = [
            'present' => $periodAttendances->where('status', AttendanceStatus::Present->value)->count(),
            'sick'    => $periodAttendances->where('status', AttendanceStatus::Sick->value)->count(),
            'leave'   => $periodAttendances->where('status', AttendanceStatus::Leave->value)->count(),
            'absent'  => $periodAttendances->where('status', AttendanceStatus::Absent->value)->count(),
            'late'    => $periodAttendances->filter(fn ($a) => $a->status === AttendanceStatus::Present->value
                && $a->check_in_at && $a->check_in_at->format('H:i:s') > $workStart)->count(),
            'work_minutes' => (int) $periodAttendances->sum('work_minutes'),
        ];

        $recentAttendances = $attendances->take(5)->map(fn ($a) => [
            'id'        => $a->id,
            'date'      => $a->date->toDateString(),
            'status'    => $a->status,
            'check_in'  => $a->check_in_at?->format('H:i'),
            'check_out' => $a->check_out_at?->format('H:i'),
        ]);

        /* (2) my activities */
        $myActivities = Activity::where('project_id', $project->id)
            ->where('assigned_to', $user->id)
            ->orderByRaw("FIELD(status,'in_progress','planned','delayed','completed')")
            ->orderBy('target_date')
            ->limit(10)
            ->get(['id', 'title', 'status', 'progress', 'target_date']);

        /* (3) activity stats — agregat di DB (BRD FR-001: exclude cancelled) */
        $activityStatsRow = Activity::where('project_id', $project->id)
            ->where('assigned_to', $user->id)
            ->whereIn('status', ActivityStatus::activeForProgress())
            ->selectRaw("
                COUNT(*) as total,
                SUM(status = ?) as completed,
                SUM(status = ?) as in_progress,
                SUM(status = ?) as planned,
                SUM(status = ?) as `delayed`
            ", [
                ActivityStatus::Completed->value,
                ActivityStatus::InProgress->value,
                ActivityStatus::Planned->value,
                ActivityStatus::Delayed->value,
            ])
            ->first();

        $activityStats = [
            'total'       => (int) $activityStatsRow->total,
            'completed'   => (int) $activityStatsRow->completed,
            'in_progress' => (int) $activityStatsRow->in_progress,
            'planned'     => (int) $activityStatsRow->planned,
            'delayed'     => (int) $activityStatsRow->delayed,
        ];
        $activityStats['percent'] = $activityStats['total'] > 0
            ? (int) round(($activityStats['completed'] / $activityStats['total']) * 100)
            : 0;

        /* (3b) project-wide progress (BRD FR-001) */
        $projectProgress = $project->progressStats();

        /* (4) latest request */
        $latestRequest = ManualRequest::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->latest()
            ->first(['id', 'type', 'status', 'target_date', 'created_at']);

        return Inertia::render('Dashboard/Employee', [
            'period'           => $period,
            'today'            => $today->toDateString(),
            'todayAttendance'  => $todayAttendance ? $this->serializeAttendance($todayAttendance) : null,
            'summary'          => $summary,
            'myActivities'     => $myActivities->map(fn ($a) => [
                'id'          => $a->id,
                'title'       => $a->title,
                'status'      => $a->status,
                'progress'    => $a->progress,
                'target_date' => $a->target_date?->toDateString(),
            ]),
            'activityStats'    => $activityStats,
            'projectProgress'  => $projectProgress,
            'recentAttendances'=> $recentAttendances->values(),
            'latestRequest'    => $latestRequest,
        ]);
    }

    /** Dashboard Manager (Supervisor / Admin Proyek / Super Admin per proyek) — mockup 10.3 */
    private function managerView(Project $project, string $role, Carbon $today, Carbon $start, Carbon $end, string $period): Response
    {
        $cacheKey = "proj:{$project->id}:dash:mgr:{$period}:" . $today->toDateString();

        $payload = Cache::remember($cacheKey, now()->addSeconds(45), function () use ($project, $today, $start, $end) {
            /* (1) member list — single query */
            $members = $project->users()
                ->select('users.id', 'users.name', 'users.avatar_path', 'project_users.role')
                ->orderBy('users.name')
                ->get();

            /* (2) today attendance untuk semua member sekaligus — keyBy user_id */
            $todayAtt = Attendance::where('project_id', $project->id)
                ->whereDate('date', $today)
                ->whereIn('user_id', $members->pluck('id'))
                ->get([
                    'id', 'user_id', 'status', 'check_in_at', 'check_out_at',
                    'work_minutes', 'check_in_lat', 'check_in_lng',
                ])
                ->keyBy('user_id');

            $teamToday = $members->map(function ($u) use ($todayAtt) {
                $att = $todayAtt->get($u->id);
                return [
                    'id'         => $u->id,
                    'name'       => $u->name,
                    'role'       => $u->role,
                    'avatar_url' => $u->avatar_path ? asset('storage/' . $u->avatar_path) : null,
                    'check_in'   => $att?->check_in_at?->format('H:i'),
                    'check_out'  => $att?->check_out_at?->format('H:i'),
                    'work_min'   => $att?->work_minutes,
                    'status'     => $att?->status ?? AttendanceStatus::Absent->value,
                    'lat'        => $att?->check_in_lat,
                    'lng'        => $att?->check_in_lng,
                ];
            });

            /* (3) period KPI agregat di DB (1 query) */
            $kpiAgg = Attendance::where('project_id', $project->id)
                ->whereBetween('date', [$start, $end])
                ->selectRaw("
                    SUM(status = ?) as total_attendance,
                    SUM(work_minutes) as total_minutes
                ", [AttendanceStatus::Present->value])
                ->first();

            // BRD FR-001: exclude task ber-status 'cancelled' dari denominator.
            $taskAgg = Activity::where('project_id', $project->id)
                ->whereIn('status', ActivityStatus::activeForProgress())
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(status = ?) as completed
                ", [ActivityStatus::Completed->value])
                ->first();

            $kpi = [
                'total_members'     => $members->count(),
                'total_attendance'  => (int) $kpiAgg->total_attendance,
                'total_work_hours'  => (int) round((int) $kpiAgg->total_minutes / 60),
                'tasks_completed'   => (int) $taskAgg->completed,
                'tasks_total'       => (int) $taskAgg->total,
            ];
            $kpi['percent'] = $kpi['tasks_total'] > 0
                ? (int) round(($kpi['tasks_completed'] / $kpi['tasks_total']) * 100)
                : 0;

            /* Attendance-rate periode ini vs periode sebelumnya — utk summary chart.
             * Rate = present_count / expected_slots (members × days kerja di periode). */
            $periodDays = max(1, (int) $start->diffInDays($end) + 1);
            $expectedSlots = max(1, $members->count() * $periodDays);
            $kpi['attendance_rate'] = (int) round(($kpi['total_attendance'] / $expectedSlots) * 100);

            $prevStart = $start->copy()->subDays($periodDays);
            $prevEnd   = $start->copy()->subDay();
            $prevPresent = (int) Attendance::where('project_id', $project->id)
                ->whereBetween('date', [$prevStart->toDateString(), $prevEnd->toDateString()])
                ->where('status', AttendanceStatus::Present->value)
                ->count();
            $prevRate = (int) round(($prevPresent / $expectedSlots) * 100);
            $kpi['attendance_rate_prev']  = $prevRate;
            $kpi['attendance_rate_delta'] = $kpi['attendance_rate'] - $prevRate;

            /* (4) chart 7-day — single grouped query */
            $chartStart = $today->copy()->subDays(6)->startOfDay();
            $chartRows = Attendance::where('project_id', $project->id)
                ->whereBetween('date', [$chartStart->toDateString(), $today->toDateString()])
                ->select('date', 'status', 'check_in_at')
                ->get();

            $workStart = $project->work_start;
            $byDate = $chartRows->groupBy(fn ($r) => $r->date->toDateString());

            $chart = collect();
            for ($i = 6; $i >= 0; $i--) {
                $d = $today->copy()->subDays($i);
                $rows = $byDate->get($d->toDateString(), collect());
                $chart->push([
                    'date'    => $d->toDateString(),
                    'label'   => ucfirst($d->isoFormat('ddd')),
                    'present' => $rows->where('status', AttendanceStatus::Present->value)->count(),
                    'late'    => $rows->filter(fn ($r) => $r->status === AttendanceStatus::Present->value
                        && $r->check_in_at && $r->check_in_at->format('H:i:s') > $workStart)->count(),
                    'absent'  => $rows->where('status', AttendanceStatus::Absent->value)->count(),
                ]);
            }

            /* (5) tasks recent */
            $tasks = Activity::where('project_id', $project->id)
                ->with('assignee:id,name')
                ->orderByDesc('updated_at')
                ->limit(10)
                ->get(['id', 'title', 'status', 'progress', 'target_date', 'assigned_to'])
                ->map(fn ($t) => [
                    'id'           => $t->id,
                    'title'        => $t->title,
                    'status'       => $t->status,
                    'progress'     => $t->progress,
                    'target_date'  => $t->target_date?->toDateString(),
                    'assignee'     => $t->assignee?->only(['id', 'name']),
                ]);

            /* (6) pending count */
            $pending = ManualRequest::where('project_id', $project->id)
                ->where('status', ManualRequestStatus::Pending->value)
                ->count();

            return [
                'kpi'              => $kpi,
                'team'             => $teamToday,
                'chart'            => $chart,
                'tasks'            => $tasks,
                'pendingApprovals' => $pending,
            ];
        });

        return Inertia::render('Dashboard/Manager', [
            'period' => $period,
            'role'   => $role,
            ...$payload,
        ]);
    }

    private function resolvePeriod(string $period): array
    {
        return match ($period) {
            'day'   => [today(), today()],
            'month' => [today()->startOfMonth(), today()->endOfMonth()],
            default => [today()->startOfWeek(Carbon::MONDAY), today()->endOfWeek(Carbon::SUNDAY)],
        };
    }

    private function serializeAttendance(Attendance $a): array
    {
        return [
            'id'             => $a->id,
            'date'           => $a->date->toDateString(),
            'status'         => $a->status,
            'check_in_at'    => $a->check_in_at?->format('H:i'),
            'check_out_at'   => $a->check_out_at?->format('H:i'),
            'work_minutes'   => $a->work_minutes,
            'check_in_oor'   => (bool) $a->check_in_out_of_range,
            'check_out_oor'  => (bool) $a->check_out_out_of_range,
            'distance_in_m'  => $a->check_in_distance_m,
            'distance_out_m' => $a->check_out_distance_m,
        ];
    }
}
