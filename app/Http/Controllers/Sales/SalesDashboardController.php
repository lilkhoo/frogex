<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\DailySalesEntry;
use App\Models\DailyTargetBreakdown;
use App\Models\Project;
use App\Models\SalesTarget;
use App\Services\SalesAchievementService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Achievement Dashboard.
 *
 * Per requirement user: target/task itu personal tapi HARUS ada akumulasi tim.
 * Karena itu seluruh role (termasuk karyawan) selalu melihat:
 *   • Donut "Pribadi" (data dirinya)
 *   • Donut "Tim"    (agregat proyek)
 *
 * Manager (admin_proyek/supervisor/super_admin) tambahan: tabel per-member breakdown.
 */
class SalesDashboardController extends Controller
{
    public function show(Request $request, Project $project, SalesAchievementService $svc): Response
    {
        $user   = $request->user();
        $role   = $user->effectiveRoleInProject($project);
        $period = $request->string('period', 'month')->toString();

        [$start, $end] = $this->resolvePeriod($period);

        $isManager = in_array($role, ['admin_proyek', 'supervisor', 'super_admin'], true);

        $personal = $svc->forUserPeriod($user, $project, $start, $end);
        $team     = $svc->forProjectPeriod($project, $start, $end);

        /* Chart 7 hari terakhir — selalu anchor di today, bukan ikut period filter
         * (kalau period=month, $end = endOfMonth bisa di masa depan = entries kosong). */
        $chart = $this->buildChart($project, $user);

        return Inertia::render('Sales/Dashboard', [
            'period'    => $period,
            'role'      => $role,
            'isManager' => $isManager,
            'personal'  => $personal,
            'team'      => $team,
            'chart'     => $chart,
        ]);
    }

    private function resolvePeriod(string $period): array
    {
        return match ($period) {
            'day'   => [today(), today()],
            'week'  => [today()->startOfWeek(Carbon::MONDAY), today()->endOfWeek(Carbon::SUNDAY)],
            default => [today()->startOfMonth(), today()->endOfMonth()],
        };
    }

    /**
     * Build 7-day chart data: Mon-Sun terakhir (anchor di today).
     *   { date, label, personal_actual, personal_target, team_actual, team_target }
     *
     * Target sales bisa span 2 bulan (mis. hari ini awal bulan baru, 7 hari ke belakang
     * masih bulan lalu). Karena itu loop daily target per-hari berdasarkan bulan tiap titik,
     * bukan ambil sekali dari bulan saat ini saja.
     */
    private function buildChart(Project $project, $user): \Illuminate\Support\Collection
    {
        $chartEnd   = today();
        $chartStart = $chartEnd->copy()->subDays(6)->startOfDay();

        /* Actual sales per hari — single grouped query untuk pribadi & tim */
        $personalRows = DailySalesEntry::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->whereBetween('date', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->selectRaw('date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $teamRows = DailySalesEntry::where('project_id', $project->id)
            ->whereBetween('date', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->selectRaw('date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        /* Target per hari — ambil dari daily_target_breakdowns yang sudah mencakup
         * variasi bulan (mis. seeder generate 2 bulan lalu / bulan ini / dst). */
        $userTargetIds = SalesTarget::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->whereBetween('period_year', [$chartStart->year, $chartEnd->year])
            ->published()
            ->pluck('id')
            ->all();

        $teamTargetIds = SalesTarget::where('project_id', $project->id)
            ->whereBetween('period_year', [$chartStart->year, $chartEnd->year])
            ->published()
            ->pluck('id')
            ->all();

        $personalTargetByDate = empty($userTargetIds) ? collect() : DailyTargetBreakdown::whereIn('sales_target_id', $userTargetIds)
            ->whereBetween('date', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->selectRaw('date, SUM(target_amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $teamTargetByDate = empty($teamTargetIds) ? collect() : DailyTargetBreakdown::whereIn('sales_target_id', $teamTargetIds)
            ->whereBetween('date', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->selectRaw('date, SUM(target_amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $chart = collect();
        for ($i = 6; $i >= 0; $i--) {
            $d = $chartEnd->copy()->subDays($i);
            $key = $d->toDateString();
            $personalActual = (float) ($personalRows[$key] ?? 0);
            $teamActual     = (float) ($teamRows[$key] ?? 0);
            $personalTarget = (float) ($personalTargetByDate[$key] ?? 0);
            $teamTarget     = (float) ($teamTargetByDate[$key] ?? 0);

            $chart->push([
                'date'             => $key,
                'label'            => ucfirst($d->isoFormat('ddd')),
                'personal_actual'  => $personalActual,
                'personal_target'  => $personalTarget,
                'team_actual'      => $teamActual,
                'team_target'      => $teamTarget,
                'personal_percent' => $personalTarget > 0 ? (int) round($personalActual / $personalTarget * 100) : 0,
                'team_percent'     => $teamTarget > 0 ? (int) round($teamActual / $teamTarget * 100) : 0,
            ]);
        }
        return $chart;
    }
}
