<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreDailyEntryRequest;
use App\Models\DailyKpiEntry;
use App\Models\DailySalesEntry;
use App\Models\Project;
use App\Services\SalesAchievementService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Flowchart Team path (per-individu):
 *   Input Daily Achievement → Input Daily Sales → Input Task KPI
 *
 * Target diambil dari sales_targets milik user yang login (per-individu).
 */
class DailyEntryController extends Controller
{
    public function index(Request $request, Project $project, SalesAchievementService $svc): Response
    {
        $user = $request->user();
        $date = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())->startOfDay()
            : today();

        $target = $project->activeTargetForUser($user->id, $date->year, $date->month);

        $existing = DailySalesEntry::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->whereDate('date', $date)
            ->first();

        $existingKpis = $existing
            ? DailyKpiEntry::where('daily_sales_entry_id', $existing->id)
                ->pluck('actual_value', 'kpi_key')
                ->toArray()
            : [];

        $todayAchievement = $svc->forUserPeriod($user, $project, $date, $date);
        $monthAchievement = $svc->forUserPeriod(
            $user, $project,
            $date->copy()->startOfMonth(), $date->copy()->endOfMonth(),
        );

        /* Agregat tim untuk hari & bulan ini (semua role bisa lihat — sesuai requirement
         * "ada target pribadi dan target tim"). */
        $teamToday = $svc->forProjectPeriod($project, $date, $date);
        $teamMonth = $svc->forProjectPeriod(
            $project,
            $date->copy()->startOfMonth(), $date->copy()->endOfMonth(),
        );

        $recent = DailySalesEntry::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get(['id', 'date', 'amount', 'notes']);

        return Inertia::render('Sales/DailyForm', [
            'date'             => $date->toDateString(),
            'target'           => $target ? [
                'id'                    => $target->id,
                'period_year'           => $target->period_year,
                'period_month'          => $target->period_month,
                'monthly_target_amount' => (float) $target->monthly_target_amount,
                'kpi_definitions'       => $target->kpi_definitions ?? [],
            ] : null,
            'existing'         => $existing ? [
                'id'     => $existing->id,
                'amount' => (float) $existing->amount,
                'notes'  => $existing->notes,
                'kpis'   => $existingKpis,
            ] : null,
            'todayAchievement' => $todayAchievement,
            'monthAchievement' => $monthAchievement,
            'teamToday'        => $teamToday,
            'teamMonth'        => $teamMonth,
            'recent'           => $recent,
        ]);
    }

    public function store(StoreDailyEntryRequest $request, Project $project, SalesAchievementService $svc): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $date = Carbon::parse($data['date'])->startOfDay();

        $target = $project->activeTargetForUser($user->id, $date->year, $date->month);
        if (! $target) {
            return back()->with('error', "Anda belum memiliki target ter-publish untuk periode {$date->format('Y-m')}. Hubungi admin proyek.");
        }

        $validKeys = collect($target->kpi_definitions ?? [])->pluck('key')->filter()->all();

        DB::transaction(function () use ($user, $project, $target, $date, $data, $validKeys) {
            /** @var DailySalesEntry $entry */
            $entry = DailySalesEntry::updateOrCreate(
                [
                    'user_id'    => $user->id,
                    'project_id' => $project->id,
                    'date'       => $date->toDateString(),
                ],
                [
                    'sales_target_id' => $target->id,
                    'amount'          => $data['amount'],
                    'notes'           => $data['notes'] ?? null,
                ]
            );

            foreach ((array) ($data['kpis'] ?? []) as $row) {
                $key = $row['key'] ?? null;
                if (! $key || ! in_array($key, $validKeys, true)) continue;

                DailyKpiEntry::updateOrCreate(
                    [
                        'user_id'    => $user->id,
                        'project_id' => $project->id,
                        'date'       => $date->toDateString(),
                        'kpi_key'    => $key,
                    ],
                    [
                        'sales_target_id'      => $target->id,
                        'daily_sales_entry_id' => $entry->id,
                        'actual_value'         => (float) $row['actual_value'],
                    ]
                );
            }
        });

        $svc->bust($project, $user);

        return back()->with('success', 'Pencapaian harian tersimpan.');
    }
}
