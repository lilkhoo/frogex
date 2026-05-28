<?php

namespace App\Http\Controllers\Sales;

use App\Enums\ProjectRole;
use App\Enums\SalesTargetStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreUserTargetsRequest;
use App\Models\Project;
use App\Models\SalesTarget;
use App\Services\SalesAchievementService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Flowchart Admin path (per-individu):
 *   Pilih periode → Set Target tiap karyawan + KPI → Breakdown harian → Publish
 *
 * Authorization: route group memakai middleware role.in.project:admin_proyek,supervisor
 * (super_admin auto-pass).
 *
 * URL pattern:
 *   GET    /sales/targets                              → index (ringkasan per bulan)
 *   GET    /sales/targets/create?year=YYYY&month=MM    → form bulk per-member
 *   POST   /sales/targets                              → bulk store
 *   GET    /sales/targets/{year}/{month}/edit          → bulk edit
 *   PATCH  /sales/targets/{year}/{month}               → bulk update
 *   POST   /sales/targets/{year}/{month}/breakdown     → regen daily breakdowns
 *   POST   /sales/targets/{year}/{month}/publish       → publish semua draft
 *   DELETE /sales/targets/{year}/{month}               → soft-delete periode (draft only)
 */
class SalesTargetController extends Controller
{
    public function index(Request $request, Project $project): Response
    {
        $year = $request->integer('year') ?: today()->year;

        /* Ringkasan per bulan: sum target tim, jumlah karyawan ter-set, status agregat */
        $rows = SalesTarget::where('project_id', $project->id)
            ->where('period_year', $year)
            ->selectRaw('
                period_month,
                COUNT(*)                                              as user_count,
                SUM(monthly_target_amount)                            as team_target,
                AVG(working_days_count)                               as avg_wd,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END)           as published_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END)           as draft_count
            ', [SalesTargetStatus::Published->value, SalesTargetStatus::Draft->value])
            ->groupBy('period_month')
            ->orderBy('period_month')
            ->get();

        $teamSize = $project->users()->count();

        $months = $rows->map(fn ($r) => [
            'period_month'    => (int) $r->period_month,
            'user_count'      => (int) $r->user_count,
            'team_target'     => (float) $r->team_target,
            'working_days'    => (int) round($r->avg_wd ?? 0),
            'published_count' => (int) $r->published_count,
            'draft_count'     => (int) $r->draft_count,
            'fully_published' => (int) $r->published_count === (int) $r->user_count && (int) $r->user_count > 0,
            'coverage'        => $teamSize > 0 ? (int) round($r->user_count / $teamSize * 100) : 0,
        ])->values();

        return Inertia::render('Sales/TargetIndex', [
            'months'    => $months,
            'year'      => $year,
            'team_size' => $teamSize,
        ]);
    }

    public function create(Request $request, Project $project): Response|RedirectResponse
    {
        $year  = $request->integer('year')  ?: today()->year;
        $month = $request->integer('month') ?: today()->month;

        /* Sudah ada target di periode ini → redirect ke edit */
        $exists = SalesTarget::where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->exists();

        if ($exists) {
            return redirect()->route('sales.target.edit', [
                'project' => $project->id, 'year' => $year, 'month' => $month,
            ]);
        }

        $members = $this->loadMembers($project);

        return Inertia::render('Sales/TargetForm', [
            'mode'         => 'create',
            'project'      => $project->only(['id', 'name', 'work_start', 'work_end']),
            'period_year'  => $year,
            'period_month' => $month,
            'is_published' => false,
            'members'      => $members,
            'rows'         => $members->map(fn ($m) => [
                'user_id'               => $m['id'],
                'monthly_target_amount' => 0,
            ]),
            'kpis'         => [],
        ]);
    }

    public function store(StoreUserTargetsRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $year  = (int) $data['period_year'];
        $month = (int) $data['period_month'];

        $exists = SalesTarget::where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'period_month' => "Target untuk periode {$year}-" . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . " sudah ada — gunakan halaman Edit.",
            ])->withInput();
        }

        $kpis = $this->normalizeKpis($data['kpis'] ?? []);

        DB::transaction(function () use ($project, $user, $year, $month, $data, $kpis) {
            foreach ($data['targets'] as $row) {
                SalesTarget::create([
                    'project_id'            => $project->id,
                    'user_id'               => $row['user_id'],
                    'period_year'           => $year,
                    'period_month'          => $month,
                    'monthly_target_amount' => $row['monthly_target_amount'],
                    'kpi_definitions'       => $kpis,
                    'status'                => SalesTargetStatus::Draft->value,
                    'created_by'            => $user->id,
                ]);
            }
        });

        return redirect()
            ->route('sales.target.edit', [
                'project' => $project->id, 'year' => $year, 'month' => $month,
            ])
            ->with('success', 'Target karyawan tersimpan sebagai draft. Klik "Publish" untuk mengaktifkan.');
    }

    public function edit(Project $project, int $year, int $month): Response
    {
        $this->guardPeriod($year, $month);

        $targets = SalesTarget::with('user:id,name')
            ->where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->get();

        if ($targets->isEmpty()) {
            return Inertia::location(route('sales.target.create', [
                'project' => $project->id, 'year' => $year, 'month' => $month,
            ]));
        }

        $members = $this->loadMembers($project);
        $byUser  = $targets->keyBy('user_id');

        /* Susun row utk tiap member; user yg sudah ada target pakai nilainya. */
        $rows = $members->map(function ($m) use ($byUser) {
            $t = $byUser[$m['id']] ?? null;
            return [
                'target_id'             => $t?->id,
                'user_id'               => $m['id'],
                'monthly_target_amount' => $t ? (float) $t->monthly_target_amount : 0,
                'status'                => $t?->status,
            ];
        });

        /* KPI definitions diambil dari target pertama (asumsi sama untuk seluruh user di bulan tsb). */
        $kpis = (array) ($targets->first()?->kpi_definitions ?? []);

        $sample = $targets->first();
        $isPublished = $targets->every(fn ($t) => $t->isPublished());

        /* Aggregate breakdown untuk preview */
        $breakdownDates = DB::table('daily_target_breakdowns')
            ->whereIn('sales_target_id', $targets->pluck('id'))
            ->select('date')
            ->selectRaw('SUM(target_amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return Inertia::render('Sales/TargetForm', [
            'mode'              => 'edit',
            'project'           => $project->only(['id', 'name', 'work_start', 'work_end']),
            'period_year'       => $year,
            'period_month'      => $month,
            'is_published'      => $isPublished,
            'working_days'      => $sample?->working_days_count ?? 0,
            'members'           => $members,
            'rows'              => $rows,
            'kpis'              => $kpis,
            'breakdown_preview' => $breakdownDates,
        ]);
    }

    public function update(StoreUserTargetsRequest $request, Project $project, int $year, int $month): RedirectResponse
    {
        $this->guardPeriod($year, $month);

        $data = $request->validated();
        if ((int) $data['period_year'] !== $year || (int) $data['period_month'] !== $month) {
            abort(422, 'Periode pada URL berbeda dengan body request.');
        }

        $existing = SalesTarget::where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->get()
            ->keyBy('user_id');

        $publishedExists = $existing->contains(fn ($t) => $t->isPublished());
        if ($publishedExists) {
            return back()->with('error', 'Sebagian target sudah dipublikasikan dan tidak bisa diubah.');
        }

        $kpis = $this->normalizeKpis($data['kpis'] ?? []);
        $user = $request->user();

        DB::transaction(function () use ($project, $year, $month, $data, $existing, $kpis, $user) {
            foreach ($data['targets'] as $row) {
                $uid = $row['user_id'];
                if (isset($existing[$uid])) {
                    $existing[$uid]->update([
                        'monthly_target_amount' => $row['monthly_target_amount'],
                        'kpi_definitions'       => $kpis,
                    ]);
                } else {
                    SalesTarget::create([
                        'project_id'            => $project->id,
                        'user_id'               => $uid,
                        'period_year'           => $year,
                        'period_month'          => $month,
                        'monthly_target_amount' => $row['monthly_target_amount'],
                        'kpi_definitions'       => $kpis,
                        'status'                => SalesTargetStatus::Draft->value,
                        'created_by'            => $user->id,
                    ]);
                }
            }

            /* Reset breakdown — akan di-regen saat Publish atau klik Breakdown */
            SalesTarget::where('project_id', $project->id)
                ->forPeriod($year, $month)
                ->each(fn ($t) => $t->breakdowns()->delete());
        });

        return back()->with('success', 'Target karyawan diperbarui.');
    }

    public function destroy(Project $project, int $year, int $month): RedirectResponse
    {
        $this->guardPeriod($year, $month);

        $targets = SalesTarget::where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada target di periode ini.');
        }
        if ($targets->contains(fn ($t) => $t->isPublished())) {
            return back()->with('error', 'Sebagian target sudah dipublikasikan. Periode ini tidak bisa dihapus.');
        }

        DB::transaction(function () use ($targets) {
            foreach ($targets as $t) {
                $t->breakdowns()->delete();
                $t->delete();
            }
        });

        return redirect()
            ->route('sales.target.index', $project->id)
            ->with('success', 'Target periode ini dihapus.');
    }

    /** Regen breakdown harian (Mon-Fri only) untuk semua user_target di periode. */
    public function breakdown(Project $project, int $year, int $month, SalesAchievementService $svc): RedirectResponse
    {
        $this->guardPeriod($year, $month);

        $targets = SalesTarget::where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Belum ada target di periode ini.');
        }
        if ($targets->contains(fn ($t) => $t->isPublished())) {
            return back()->with('error', 'Sebagian target sudah dipublikasikan dan tidak bisa di-breakdown ulang.');
        }

        $days = 0;
        foreach ($targets as $t) {
            $days = $svc->regenerateBreakdown($t); // semua target dlm bulan sama → days konstan
        }

        return back()->with('success', "Breakdown harian dibuat untuk {$targets->count()} karyawan ({$days} hari kerja).");
    }

    public function publish(Request $request, Project $project, int $year, int $month, SalesAchievementService $svc): RedirectResponse
    {
        $this->guardPeriod($year, $month);

        $targets = SalesTarget::where('project_id', $project->id)
            ->forPeriod($year, $month)
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Belum ada target di periode ini.');
        }

        $publishedCount = 0;
        DB::transaction(function () use ($targets, $svc, $request, &$publishedCount) {
            foreach ($targets as $t) {
                if ($t->isPublished()) continue;
                if ($t->working_days_count <= 0 || $t->breakdowns()->count() === 0) {
                    $svc->regenerateBreakdown($t);
                }
                $t->update([
                    'status'       => SalesTargetStatus::Published->value,
                    'published_at' => now(),
                    'published_by' => $request->user()->id,
                ]);
                $publishedCount++;
            }
        });

        $svc->bust($project);

        if ($publishedCount === 0) {
            return back()->with('info', 'Tidak ada target draft untuk dipublikasikan di periode ini.');
        }

        return back()->with('success', "{$publishedCount} target karyawan dipublikasikan. Tim dapat menginput pencapaian harian.");
    }

    /* ====================== Helpers ====================== */

    private function guardPeriod(int $year, int $month): void
    {
        if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12) {
            abort(404);
        }
    }

    /** Daftar member proyek (role karyawan + supervisor → orang yg punya target). */
    private function loadMembers(Project $project)
    {
        // Hanya user aktif yang bisa diberikan target baru. Target user nonaktif
        // yang sudah ada di period tertentu tetap dirender via salesTargets relation,
        // bukan via list member ini.
        return $project->users()
            ->where('users.is_active', true)
            ->select('users.id', 'users.name', 'users.email', 'users.avatar_path')
            ->orderBy('users.name')
            ->get()
            ->map(fn ($u) => [
                'id'         => $u->id,
                'name'       => $u->name,
                'email'      => $u->email,
                'avatar_url' => $u->avatar_path ? asset('storage/' . $u->avatar_path) : null,
                'role'       => $u->pivot->role ?? null,
            ])
            ->values();
    }

    /** Bersihkan & beri key default jika kosong. */
    private function normalizeKpis(array $kpis): array
    {
        $out = [];
        $seenKeys = [];
        foreach ($kpis as $row) {
            if (! is_array($row)) continue;
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') continue;

            $key = trim((string) ($row['key'] ?? ''));
            if ($key === '') $key = Str::slug($name, '_');
            $key = Str::lower(Str::limit($key, 60, ''));
            if (isset($seenKeys[$key])) continue;
            $seenKeys[$key] = true;

            $out[] = [
                'key'          => $key,
                'name'         => $name,
                'target_value' => (float) ($row['target_value'] ?? 0),
                'unit'         => (string) ($row['unit'] ?? ''),
                'weight'       => max(0.1, (float) ($row['weight'] ?? 1)),
            ];
        }
        return $out;
    }
}
