<?php

namespace App\Services;

use App\Models\DailyKpiEntry;
use App\Models\DailySalesEntry;
use App\Models\DailyTargetBreakdown;
use App\Models\Project;
use App\Models\SalesTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Hitung Achievement Sales + KPI per-individu.
 *
 * Setelah refactor target jadi per-user:
 *   • forUserPeriod: pakai target milik user tsb
 *   • forProjectPeriod: agregat seluruh user_target (SUM target + entries grouped)
 *
 * Single-query aggregate utk skalabilitas; response hot-path di-cache 60 detik.
 */
class SalesAchievementService
{
    /** Achievement Sales untuk SATU user di rentang [start..end]. */
    public function forUserPeriod(User $user, Project $project, Carbon $start, Carbon $end): array
    {
        $target = $project->activeTargetForUser($user->id, $start->year, $start->month);

        $cacheKey = "ach:u:{$user->id}:p:{$project->id}:{$start->toDateString()}:{$end->toDateString()}";

        return Cache::remember($cacheKey, now()->addSeconds(60),
            fn () => $this->computeUserPayload($user, $project, $start, $end, $target));
    }

    /** Achievement Sales agregat seluruh tim untuk rentang [start..end]. */
    public function forProjectPeriod(Project $project, Carbon $start, Carbon $end): array
    {
        $targets = $project->activeTargetsForMonth($start->year, $start->month);

        $cacheKey = "ach:p:{$project->id}:{$start->toDateString()}:{$end->toDateString()}";

        return Cache::remember($cacheKey, now()->addSeconds(60),
            fn () => $this->computeProjectPayload($project, $start, $end, $targets));
    }

    /** Bust cache (panggil setelah create/update/delete entry/target). */
    public function bust(Project $project, ?User $user = null): void
    {
        $month = today()->startOfMonth();
        $week  = today()->startOfWeek(Carbon::MONDAY);
        $day   = today();

        $ranges = [
            [$day, $day],
            [$week, $week->copy()->endOfWeek(Carbon::SUNDAY)],
            [$month, $month->copy()->endOfMonth()],
        ];

        foreach ($ranges as [$s, $e]) {
            Cache::forget("ach:p:{$project->id}:{$s->toDateString()}:{$e->toDateString()}");
            if ($user) {
                Cache::forget("ach:u:{$user->id}:p:{$project->id}:{$s->toDateString()}:{$e->toDateString()}");
            }
        }
    }

    /* ===================== Internal: User ===================== */

    private function computeUserPayload(User $user, Project $project, Carbon $start, Carbon $end, ?SalesTarget $target): array
    {
        $userId    = $user->id;
        $projectId = $project->id;

        /* Sales actual untuk user di rentang */
        $actualAmount = (float) DailySalesEntry::where('user_id', $userId)
            ->where('project_id', $projectId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $targetAmount = $this->targetAmountInRange($target, $start, $end);

        $sales = $this->buildAchievement('Sales', $targetAmount, $actualAmount, 'IDR');

        /* KPIs */
        $kpis = $target ? $this->computeUserKpis($user, $project, $start, $end, $target) : [];

        $combined = $this->combine([$sales, ...$kpis]);

        return [
            'period'   => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            'target'   => $target ? $this->serializeTarget($target) : null,
            'sales'    => $sales,
            'kpis'     => $kpis,
            'combined' => $combined,
        ];
    }

    /* ===================== Internal: Project ===================== */

    /**
     * @param \Illuminate\Database\Eloquent\Collection<int, SalesTarget> $targets
     */
    private function computeProjectPayload(Project $project, Carbon $start, Carbon $end, Collection $targets): array
    {
        $projectId   = $project->id;
        $memberCount = $project->users()->count();
        $coverage    = $targets->count(); // jumlah karyawan yg sudah punya target di bulan ini

        /* Aggregate sales actual seluruh tim */
        $actualAmount = (float) DailySalesEntry::where('project_id', $projectId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        /* Target seluruh tim = sum daily_target_breakdowns dari semua target user di bulan ini */
        $targetIds = $targets->pluck('id')->all();
        $targetAmount = empty($targetIds) ? 0.0 : (float) DailyTargetBreakdown::whereIn('sales_target_id', $targetIds)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->sum('target_amount');

        $sales = $this->buildAchievement('Sales Tim', $targetAmount, $actualAmount, 'IDR');

        /* Per-member breakdown — actual entries dgn single grouped query */
        $perMemberActual = DailySalesEntry::where('project_id', $projectId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('user_id, SUM(amount) as total')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        /* Map: user_id → target_amount range (sum breakdown utk user tsb) */
        $perMemberTarget = $this->memberTargetMap($targets, $start, $end);

        $members = $project->users()
            ->select('users.id', 'users.name', 'users.avatar_path')
            ->orderBy('users.name')
            ->get()
            ->map(function ($m) use ($perMemberActual, $perMemberTarget) {
                $actual = (float) ($perMemberActual[$m->id]->total ?? 0);
                $tgt    = (float) ($perMemberTarget[$m->id] ?? 0);
                $percent = $tgt > 0 ? round($actual / $tgt * 100) : 0;
                return [
                    'user_id'    => $m->id,
                    'name'       => $m->name,
                    'avatar_url' => $m->avatar_path ? asset('storage/' . $m->avatar_path) : null,
                    'actual'     => $actual,
                    'target'     => $tgt,
                    'percent'    => (int) $percent,
                    'has_target' => $tgt > 0,
                    'status'     => $percent >= 100 ? 'achieved' : 'non_achieved',
                ];
            });

        /* KPI agregat tim — pakai union dari kpi_definitions seluruh user_target */
        $kpis = $this->computeProjectKpis($project, $start, $end, $targets);

        $combined = $this->combine([$sales, ...$kpis]);

        /* Sebagai sample target representatif untuk metadata UI, ambil yg pertama */
        $sampleTarget = $targets->first();

        return [
            'period'      => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            'target'      => $sampleTarget ? $this->serializeTarget($sampleTarget, [
                'monthly_target_total' => (float) $targets->sum('monthly_target_amount'),
                'coverage'             => $coverage,
                'team_size'            => $memberCount,
            ]) : null,
            'sales'       => $sales,
            'kpis'        => $kpis,
            'combined'    => $combined,
            'members'     => $members,
            'team_size'   => $memberCount,
            'coverage'    => $coverage,
        ];
    }

    private function memberTargetMap(Collection $targets, Carbon $start, Carbon $end): array
    {
        if ($targets->isEmpty()) return [];

        $targetIds = $targets->pluck('id')->all();
        $sumByTarget = DailyTargetBreakdown::whereIn('sales_target_id', $targetIds)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('sales_target_id, SUM(target_amount) as total')
            ->groupBy('sales_target_id')
            ->pluck('total', 'sales_target_id');

        return $targets->mapWithKeys(function (SalesTarget $t) use ($sumByTarget) {
            return [$t->user_id => (float) ($sumByTarget[$t->id] ?? 0)];
        })->all();
    }

    /** Total target di rentang untuk satu user_target = SUM(daily_target_breakdowns.target_amount). */
    private function targetAmountInRange(?SalesTarget $target, Carbon $start, Carbon $end): float
    {
        if (! $target) return 0.0;
        return (float) DailyTargetBreakdown::where('sales_target_id', $target->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->sum('target_amount');
    }

    private function computeUserKpis(User $user, Project $project, Carbon $start, Carbon $end, SalesTarget $target): array
    {
        $defs = (array) ($target->kpi_definitions ?? []);
        if (empty($defs)) return [];

        $sums = DailyKpiEntry::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->where('sales_target_id', $target->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('kpi_key, SUM(actual_value) as total')
            ->groupBy('kpi_key')
            ->pluck('total', 'kpi_key');

        $days = max(1, $start->diffInDays($end) + 1);

        return collect($defs)->map(function ($d) use ($sums, $days) {
            $key = $d['key'] ?? null;
            if (! $key) return null;

            $perDayTarget = (float) ($d['target_value'] ?? 0);
            $rangeTarget  = $perDayTarget * $days;
            $actual       = (float) ($sums[$key] ?? 0);
            $unit         = (string) ($d['unit'] ?? '');

            return $this->buildAchievement(
                $d['name'] ?? $key,
                $rangeTarget,
                $actual,
                $unit,
                $key,
                (float) ($d['weight'] ?? 1),
            );
        })->filter()->values()->all();
    }

    /**
     * KPI agregat project: union semua definisi KPI dari user_targets.
     * Target range = sum(per_day_target × days) untuk setiap user yang punya KPI key tersebut.
     *
     * @param \Illuminate\Database\Eloquent\Collection<int, SalesTarget> $targets
     */
    private function computeProjectKpis(Project $project, Carbon $start, Carbon $end, Collection $targets): array
    {
        if ($targets->isEmpty()) return [];

        $days = max(1, $start->diffInDays($end) + 1);

        /* Bangun aggregator per kpi_key */
        $keyMeta = [];     // key => [name, unit, weight, total_per_day_target]
        foreach ($targets as $t) {
            $defs = (array) ($t->kpi_definitions ?? []);
            foreach ($defs as $d) {
                $k = $d['key'] ?? null;
                if (! $k) continue;
                if (! isset($keyMeta[$k])) {
                    $keyMeta[$k] = [
                        'name'             => $d['name'] ?? $k,
                        'unit'             => (string) ($d['unit'] ?? ''),
                        'weight'           => (float) ($d['weight'] ?? 1),
                        'per_day_total'    => 0.0,
                    ];
                }
                $keyMeta[$k]['per_day_total'] += (float) ($d['target_value'] ?? 0);
            }
        }
        if (empty($keyMeta)) return [];

        $targetIds = $targets->pluck('id')->all();
        $sums = DailyKpiEntry::where('project_id', $project->id)
            ->whereIn('sales_target_id', $targetIds)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('kpi_key, SUM(actual_value) as total')
            ->groupBy('kpi_key')
            ->pluck('total', 'kpi_key');

        $out = [];
        foreach ($keyMeta as $key => $meta) {
            $rangeTarget = $meta['per_day_total'] * $days;
            $actual      = (float) ($sums[$key] ?? 0);
            $out[] = $this->buildAchievement(
                $meta['name'],
                $rangeTarget,
                $actual,
                $meta['unit'],
                $key,
                $meta['weight'],
            );
        }
        return $out;
    }

    private function serializeTarget(SalesTarget $target, array $extra = []): array
    {
        return array_merge([
            'id'                    => $target->id,
            'user_id'               => $target->user_id,
            'period_year'           => $target->period_year,
            'period_month'          => $target->period_month,
            'monthly_target_amount' => (float) $target->monthly_target_amount,
            'working_days_count'    => $target->working_days_count,
            'kpi_definitions'       => $target->kpi_definitions ?? [],
        ], $extra);
    }

    private function buildAchievement(string $name, float $target, float $actual, string $unit = '', ?string $key = null, float $weight = 1.0): array
    {
        $percent = $target > 0 ? (int) round($actual / $target * 100) : 0;
        return [
            'key'     => $key,
            'name'    => $name,
            'unit'    => $unit,
            'weight'  => $weight,
            'target'  => $target,
            'actual'  => $actual,
            'percent' => $percent,
            'status'  => $percent >= 100 ? 'achieved' : 'non_achieved',
            'color'   => $percent >= 100 ? 'green' : 'red',
        ];
    }

    /** Weighted average dari array achievement → 1 ringkasan combined. */
    private function combine(array $items): array
    {
        $items = array_values(array_filter($items));
        if (empty($items)) {
            return ['percent' => 0, 'status' => 'non_achieved', 'color' => 'red'];
        }

        $totalW = 0.0;
        $sumW   = 0.0;
        foreach ($items as $it) {
            $w = (float) ($it['weight'] ?? 1);
            $totalW += $w;
            $sumW   += $w * (int) ($it['percent'] ?? 0);
        }
        $avg = $totalW > 0 ? (int) round($sumW / $totalW) : 0;
        return [
            'percent' => $avg,
            'status'  => $avg >= 100 ? 'achieved' : 'non_achieved',
            'color'   => $avg >= 100 ? 'green' : 'red',
        ];
    }

    /* ================== Helpers untuk admin (breakdown harian) ================== */

    /**
     * Generate breakdown harian (Mon-Fri only) untuk target user. Idempoten.
     * Return jumlah hari kerja.
     */
    public function regenerateBreakdown(SalesTarget $target): int
    {
        $start = $target->periodStart();
        $end   = $target->periodEnd();

        $workingDays = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if (! $d->isWeekend()) {
                $workingDays[] = $d->toDateString();
            }
        }
        $count = count($workingDays);
        if ($count === 0) {
            return 0;
        }

        $perDay = round((float) $target->monthly_target_amount / $count, 2);

        DB::transaction(function () use ($target, $workingDays, $perDay, $count) {
            $target->breakdowns()->delete();

            $rows = [];
            foreach ($workingDays as $date) {
                $rows[] = [
                    'sales_target_id' => $target->id,
                    'date'            => $date,
                    'target_amount'   => $perDay,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
            }
            \App\Models\DailyTargetBreakdown::insert($rows);

            $target->update(['working_days_count' => $count]);
        });

        return $count;
    }
}
