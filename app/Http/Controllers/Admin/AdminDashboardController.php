<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $today = today();

        $payload = Cache::remember('admin:dashboard:' . $today->toDateString(), now()->addSeconds(45), function () use ($today) {
            $weekStart = $today->copy()->startOfWeek();
            $weekEnd   = $today->copy()->endOfWeek();

            /* (1) KPI agregat — 3 query (User, Project, Attendance, Activity) */
            $userCount     = User::where('is_active', true)->where('is_super_admin', false)->count();
            $projectCount  = Project::where('status', 'active')->count();

            $attAgg = Attendance::selectRaw("
                SUM(date = ? AND status = ?) as today_present,
                SUM(work_minutes * (date BETWEEN ? AND ?)) as week_minutes
            ", [$today->toDateString(), AttendanceStatus::Present->value, $weekStart->toDateString(), $weekEnd->toDateString()])
                ->first();

            $taskAgg = Activity::selectRaw("
                COUNT(*) as total,
                SUM(status = ?) as completed
            ", [ActivityStatus::Completed->value])->first();

            $kpi = [
                'total_users'             => $userCount,
                'total_projects'          => $projectCount,
                'total_attendance_today'  => (int) $attAgg->today_present,
                'total_work_hours_week'   => (int) round((int) $attAgg->week_minutes / 60),
                'tasks_completed'         => (int) $taskAgg->completed,
                'tasks_total'             => (int) $taskAgg->total,
            ];
            $kpi['percent'] = $kpi['tasks_total'] > 0
                ? (int) round(($kpi['tasks_completed'] / $kpi['tasks_total']) * 100)
                : 0;

            /* (2) Activity monitoring — 1 query dengan eager load */
            $teamToday = Attendance::with(['user:id,name,avatar_path', 'project:id,name'])
                ->whereDate('date', $today)
                ->orderByDesc('check_in_at')
                ->limit(10)
                ->get(['id', 'user_id', 'project_id', 'check_in_at', 'check_out_at', 'work_minutes', 'status'])
                ->map(fn ($a) => [
                    'id'         => $a->user_id,
                    'name'       => $a->user?->name,
                    'project'    => $a->project?->name,
                    'avatar_url' => $a->user?->avatar_path ? asset('storage/' . $a->user->avatar_path) : null,
                    'check_in'   => $a->check_in_at?->format('H:i'),
                    'check_out'  => $a->check_out_at?->format('H:i'),
                    'work_min'   => $a->work_minutes,
                    'status'     => $a->status,
                ]);

            /* (3) Chart 7-day — single query, group by date */
            $chartStart = $today->copy()->subDays(6)->startOfDay();
            $chartRows = Attendance::whereBetween('date', [$chartStart->toDateString(), $today->toDateString()])
                ->select('date', 'status', 'check_in_at')
                ->get();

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
                        && $r->check_in_at && $r->check_in_at->format('H:i') > '08:00')->count(),
                    'absent'  => $rows->where('status', AttendanceStatus::Absent->value)->count(),
                ]);
            }

            /* (4) Project list */
            $projects = Project::where('status', 'active')
                ->withCount(['users', 'activities'])
                ->orderBy('name')
                ->limit(20)
                ->get(['id', 'name', 'status']);

            /* (5) Recent tasks */
            $tasks = Activity::with(['assignee:id,name', 'project:id,name'])
                ->orderByDesc('updated_at')
                ->limit(10)
                ->get(['id', 'title', 'status', 'progress', 'target_date', 'assigned_to', 'project_id'])
                ->map(fn ($t) => [
                    'id'           => $t->id,
                    'title'        => $t->title,
                    'project'      => $t->project?->only(['id', 'name']),
                    'status'       => $t->status,
                    'progress'     => $t->progress,
                    'target_date'  => $t->target_date?->toDateString(),
                    'assignee'     => $t->assignee?->only(['id', 'name']),
                ]);

            return [
                'kpi'      => $kpi,
                'team'     => $teamToday,
                'chart'    => $chart,
                'projects' => $projects,
                'tasks'    => $tasks,
            ];
        });

        return Inertia::render('Admin/Dashboard', $payload);
    }
}
