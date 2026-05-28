<?php

namespace App\Services;

use App\Models\DailyTask;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Agregat task harian — pribadi & tim. Single-query aggregate utk skalabilitas
 * (project bisa banyak member, jangan loop in-PHP).
 */
class DailyTaskService
{
    /**
     * Statistik task user pada satu tanggal:
     *   ['total' => N, 'done' => M, 'percent' => P, 'pending' => N-M]
     */
    public function userStats(User $user, Project $project, Carbon $date): array
    {
        $row = DailyTask::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->forDate($date)
            ->selectRaw('COUNT(*) as total, SUM(is_done = 1) as done')
            ->first();

        return $this->buildStats((int) ($row->total ?? 0), (int) ($row->done ?? 0));
    }

    /**
     * Statistik tim untuk satu tanggal (semua user di project).
     */
    public function projectStats(Project $project, Carbon $date): array
    {
        $row = DailyTask::where('project_id', $project->id)
            ->forDate($date)
            ->selectRaw('COUNT(*) as total, SUM(is_done = 1) as done')
            ->first();

        $contributors = (int) DailyTask::where('project_id', $project->id)
            ->forDate($date)
            ->distinct('user_id')
            ->count('user_id');

        $stats = $this->buildStats((int) ($row->total ?? 0), (int) ($row->done ?? 0));
        $stats['contributors'] = $contributors;
        $stats['team_size']    = $project->users()->count();
        return $stats;
    }

    /**
     * Statistik per-anggota proyek pada satu tanggal — utk dashboard manager.
     * Single grouped query → no N+1.
     *
     * @return Collection<int, array{user_id:int,name:string,avatar_url:?string,total:int,done:int,percent:int}>
     */
    public function projectMemberStats(Project $project, Carbon $date): Collection
    {
        $rows = DailyTask::where('project_id', $project->id)
            ->forDate($date)
            ->selectRaw('user_id, COUNT(*) as total, SUM(is_done = 1) as done')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        return $project->users()
            ->select('users.id', 'users.name', 'users.avatar_path')
            ->orderBy('users.name')
            ->get()
            ->map(function ($u) use ($rows) {
                $r       = $rows[$u->id] ?? null;
                $total   = (int) ($r->total ?? 0);
                $done    = (int) ($r->done ?? 0);
                $percent = $total > 0 ? (int) round($done / $total * 100) : 0;
                return [
                    'user_id'    => $u->id,
                    'name'       => $u->name,
                    'avatar_url' => $u->avatar_path ? asset('storage/' . $u->avatar_path) : null,
                    'total'      => $total,
                    'done'       => $done,
                    'percent'    => $percent,
                    'has_tasks'  => $total > 0,
                ];
            })
            ->values();
    }

    /**
     * Tren 7 hari terakhir (% selesai per hari) untuk user atau tim.
     * Single grouped query.
     *
     * @return Collection<int, array{date:string,label:string,total:int,done:int,percent:int}>
     */
    public function trend(Project $project, ?User $user, Carbon $end, int $days = 7): Collection
    {
        $start = $end->copy()->subDays($days - 1)->startOfDay();
        $q = DailyTask::where('project_id', $project->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        if ($user) {
            $q->where('user_id', $user->id);
        }
        $rows = $q->selectRaw('date, COUNT(*) as total, SUM(is_done = 1) as done')
            ->groupBy('date')
            ->get()
            ->keyBy(fn ($r) => (string) $r->date);

        $out = collect();
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = $end->copy()->subDays($i);
            $key = $d->toDateString();
            $r = $rows[$key] ?? null;
            $total   = (int) ($r->total ?? 0);
            $done    = (int) ($r->done ?? 0);
            $percent = $total > 0 ? (int) round($done / $total * 100) : 0;
            $out->push([
                'date'    => $key,
                'label'   => ucfirst($d->isoFormat('ddd')),
                'total'   => $total,
                'done'    => $done,
                'percent' => $percent,
            ]);
        }
        return $out;
    }

    private function buildStats(int $total, int $done): array
    {
        $percent = $total > 0 ? (int) round($done / $total * 100) : 0;
        return [
            'total'   => $total,
            'done'    => $done,
            'pending' => max(0, $total - $done),
            'percent' => $percent,
            'status'  => $percent >= 100 && $total > 0 ? 'achieved' : 'non_achieved',
            'color'   => $percent >= 100 && $total > 0 ? 'green' : ($total === 0 ? 'gray' : 'red'),
        ];
    }
}
