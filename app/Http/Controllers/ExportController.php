<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\DailySalesEntry;
use App\Models\DailyTask;
use App\Models\Project;
use App\Models\SalesTarget;
use App\Services\SpreadsheetWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export riwayat ke .xls (SpreadsheetML 2003) — tanpa dependency tambahan.
 *
 * Tiga endpoint per-project:
 *   • attendance     — Riwayat Kehadiran (filter month=YYYY-MM)
 *   • daily-tasks    — Tasklist Karyawan (filter month=YYYY-MM, optional user_id)
 *   • sales-history  — Riwayat Sales (filter year, month opsional)
 *
 * Otorisasi:
 *   • Karyawan: hanya boleh export data dirinya sendiri.
 *   • Supervisor / admin_proyek / super_admin: data seluruh tim di proyek.
 *   • Sales history: hanya manager (supervisor/admin_proyek/super_admin).
 *
 * Performa: chunk lazy-load (`cursor()`) + writer streaming → aman utk dataset besar.
 */
class ExportController extends Controller
{
    private const ROLES_MANAGER = ['admin_proyek', 'supervisor', 'super_admin'];

    /* ============================================================
     | 1) Riwayat Kehadiran
     * ============================================================ */
    public function attendance(Request $request, Project $project): StreamedResponse
    {
        $user  = $request->user();
        $role  = $user->effectiveRoleInProject($project);
        $month = $request->string('month', today()->format('Y-m'))->toString();

        [$start, $end] = $this->resolveMonthRange($month);

        $isManager = $this->isManager($role);

        $query = Attendance::query()
            ->with(['user:id,name,nik,email'])
            ->where('project_id', $project->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')
            ->orderBy('user_id');

        if (! $isManager) {
            $query->where('user_id', $user->id);
        }

        $columns = [
            ['header' => 'Tanggal',          'type' => 'date',     'width' => 80],
            ['header' => 'NIK',              'type' => 'string',   'width' => 90],
            ['header' => 'Nama Karyawan',    'type' => 'string',   'width' => 180],
            ['header' => 'Email',            'type' => 'string',   'width' => 160],
            ['header' => 'Status',           'type' => 'string',   'width' => 90],
            ['header' => 'Check-in',         'type' => 'datetime', 'width' => 110],
            ['header' => 'Check-out',        'type' => 'datetime', 'width' => 110],
            ['header' => 'Break In',         'type' => 'datetime', 'width' => 110],
            ['header' => 'Break Out',        'type' => 'datetime', 'width' => 110],
            ['header' => 'Durasi Istirahat (mnt)', 'type' => 'integer', 'width' => 90],
            ['header' => 'Overbreak (mnt)',  'type' => 'integer',  'width' => 80],
            ['header' => 'Durasi Kerja (mnt)','type' => 'integer', 'width' => 90],
            ['header' => 'Durasi Kerja',     'type' => 'string',   'width' => 100],
            ['header' => 'Jarak Check-in (m)', 'type' => 'integer','width' => 90],
            ['header' => 'OOR Check-in',     'type' => 'string',   'width' => 80],
            ['header' => 'Jarak Check-out (m)','type' => 'integer','width' => 90],
            ['header' => 'OOR Check-out',    'type' => 'string',   'width' => 80],
            ['header' => 'Catatan',          'type' => 'string',   'width' => 200],
        ];

        $rows = function () use ($query) {
            foreach ($query->cursor() as $a) {
                yield [
                    $a->date,
                    $a->user?->nik,
                    $a->user?->name,
                    $a->user?->email,
                    $this->statusLabel($a->status),
                    $a->check_in_at,
                    $a->check_out_at,
                    $a->break_in_at,
                    $a->break_out_at,
                    $a->total_break_minutes,
                    $a->overbreak_minutes,
                    $a->work_minutes,
                    $this->formatMinutes($a->work_minutes),
                    $a->check_in_distance_m,
                    $a->check_in_out_of_range ? 'Ya' : 'Tidak',
                    $a->check_out_distance_m,
                    $a->check_out_out_of_range ? 'Ya' : 'Tidak',
                    $a->notes,
                ];
            }
        };

        $writer = (new SpreadsheetWriter('Riwayat Kehadiran'))->addSheet('Kehadiran', [
            'title_row' => 'Riwayat Kehadiran — ' . $project->name,
            'meta_rows' => [
                'Periode'       => $start->isoFormat('MMMM YYYY'),
                'Rentang'       => $start->toDateString() . ' s/d ' . $end->toDateString(),
                'Cakupan'       => $isManager ? 'Seluruh tim proyek' : $user->name . ' (pribadi)',
                'Diunduh oleh'  => $user->name . ' (' . $role . ')',
                'Tanggal unduh' => now()->toDateTimeString(),
            ],
            'columns' => $columns,
            'rows'    => $rows(),
        ]);

        $filename = sprintf(
            'kehadiran_%s_%s.xls',
            $this->slug($project->name),
            $start->format('Y-m'),
        );

        return $writer->download($filename);
    }

    /* ============================================================
     | 2) Tasklist Karyawan
     * ============================================================ */
    public function dailyTasks(Request $request, Project $project): StreamedResponse
    {
        $user  = $request->user();
        $role  = $user->effectiveRoleInProject($project);
        $isManager = $this->isManager($role);

        $month = $request->string('month', today()->format('Y-m'))->toString();
        [$start, $end] = $this->resolveMonthRange($month);

        $query = DailyTask::query()
            ->with(['user:id,name,nik,email'])
            ->where('project_id', $project->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')
            ->orderBy('user_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        if (! $isManager) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->integer('user_id'));
        }

        $columns = [
            ['header' => 'Tanggal',       'type' => 'date',    'width' => 80],
            ['header' => 'NIK',           'type' => 'string',  'width' => 90],
            ['header' => 'Nama Karyawan', 'type' => 'string',  'width' => 180],
            ['header' => 'Email',         'type' => 'string',  'width' => 160],
            ['header' => 'Judul Task',    'type' => 'string',  'width' => 320],
            ['header' => 'Urutan',        'type' => 'integer', 'width' => 60],
            ['header' => 'Status',        'type' => 'string',  'width' => 90],
            ['header' => 'Selesai Pada',  'type' => 'datetime','width' => 120],
            ['header' => 'Dibuat Pada',   'type' => 'datetime','width' => 120],
        ];

        $rows = function () use ($query) {
            foreach ($query->cursor() as $t) {
                yield [
                    $t->date,
                    $t->user?->nik,
                    $t->user?->name,
                    $t->user?->email,
                    $t->title,
                    $t->sort_order,
                    $t->is_done ? 'Selesai' : 'Belum',
                    $t->done_at,
                    $t->created_at,
                ];
            }
        };

        $writer = (new SpreadsheetWriter('Tasklist Karyawan'))->addSheet('Daily Tasks', [
            'title_row' => 'Tasklist Karyawan — ' . $project->name,
            'meta_rows' => [
                'Periode'       => $start->isoFormat('MMMM YYYY'),
                'Rentang'       => $start->toDateString() . ' s/d ' . $end->toDateString(),
                'Cakupan'       => $isManager
                    ? ($request->filled('user_id') ? 'Karyawan terpilih' : 'Seluruh tim proyek')
                    : $user->name . ' (pribadi)',
                'Diunduh oleh'  => $user->name . ' (' . $role . ')',
                'Tanggal unduh' => now()->toDateTimeString(),
            ],
            'columns' => $columns,
            'rows'    => $rows(),
        ]);

        $filename = sprintf(
            'tasklist_%s_%s.xls',
            $this->slug($project->name),
            $start->format('Y-m'),
        );

        return $writer->download($filename);
    }

    /* ============================================================
     | 3) Riwayat Sales (Per BRD: kolom Nama Project, Spv/Manager,
     |    Nama Team, Target, Achievement, % achievement)
     * ============================================================ */
    public function salesHistory(Request $request, Project $project): StreamedResponse
    {
        $user = $request->user();
        $role = $user->effectiveRoleInProject($project);

        abort_unless($this->isManager($role), 403, 'Hanya supervisor/admin yang dapat export Riwayat Sales.');

        $year  = (int) ($request->integer('year') ?: today()->year);
        $month = $request->filled('month') ? (int) $request->integer('month') : null;

        /* Daftar supervisor/admin proyek untuk metadata "Spv/Manager" */
        $spvNames = $project->users()
            ->whereIn('project_users.role', ['supervisor', 'admin_proyek'])
            ->orderBy('users.name')
            ->pluck('users.name')
            ->all();
        $spvLabel = empty($spvNames) ? '—' : implode(', ', $spvNames);

        /* Ambil semua SalesTarget published di project utk tahun (atau tahun+bulan) */
        $targetQuery = SalesTarget::query()
            ->with(['user:id,name,email,nik'])
            ->where('project_id', $project->id)
            ->where('period_year', $year)
            ->published();

        if ($month !== null) {
            $targetQuery->where('period_month', $month);
        }

        $targets = $targetQuery
            ->orderBy('period_month')
            ->orderBy('user_id')
            ->get();

        /* Build single grouped actual map: (user_id, year, month) → actual amount.
         * Pakai YEAR()/MONTH() supaya satu query saja & ter-agregat di DB. */
        $actualMap = [];
        if ($targets->isNotEmpty()) {
            $rangeStart = Carbon::create($year, $month ?? 1, 1)->startOfMonth();
            $rangeEnd   = Carbon::create($year, $month ?? 12, 1)->endOfMonth();

            $rows = DailySalesEntry::query()
                ->where('project_id', $project->id)
                ->whereBetween('date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
                ->selectRaw('user_id, YEAR(date) as y, MONTH(date) as m, SUM(amount) as total')
                ->groupBy('user_id', 'y', 'm')
                ->get();

            foreach ($rows as $r) {
                $k = $r->user_id . ':' . (int) $r->y . ':' . (int) $r->m;
                $actualMap[$k] = (float) $r->total;
            }
        }

        $columns = [
            ['header' => 'Periode',           'type' => 'string',   'width' => 80],
            ['header' => 'Nama Project',      'type' => 'string',   'width' => 200],
            ['header' => 'Spv/Manager',       'type' => 'string',   'width' => 200],
            ['header' => 'Nama Team',         'type' => 'string',   'width' => 200],
            ['header' => 'NIK',               'type' => 'string',   'width' => 90],
            ['header' => 'Email',             'type' => 'string',   'width' => 160],
            ['header' => 'Target Sales',      'type' => 'currency', 'width' => 130],
            ['header' => 'Achievement Sales', 'type' => 'currency', 'width' => 130],
            ['header' => '% Achievement',     'type' => 'number',   'width' => 100],
            ['header' => 'Status',            'type' => 'string',   'width' => 110],
        ];

        $rowsGen = function () use ($targets, $actualMap, $project, $spvLabel) {
            foreach ($targets as $t) {
                $key     = $t->user_id . ':' . $t->period_year . ':' . $t->period_month;
                $actual  = (float) ($actualMap[$key] ?? 0);
                $target  = (float) $t->monthly_target_amount;
                $percent = $target > 0 ? round($actual / $target * 100, 2) : 0.0;

                yield [
                    sprintf('%04d-%02d', $t->period_year, $t->period_month),
                    $project->name,
                    $spvLabel,
                    $t->user?->name,
                    $t->user?->nik,
                    $t->user?->email,
                    $target,
                    $actual,
                    $percent,
                    $percent >= 100 ? 'Achieved' : 'Non Achieved',
                ];
            }
        };

        $periodLabel = $month
            ? Carbon::create($year, $month, 1)->isoFormat('MMMM YYYY')
            : 'Tahun ' . $year;

        $writer = (new SpreadsheetWriter('Riwayat Sales'))->addSheet('Sales', [
            'title_row' => 'Riwayat Sales — ' . $project->name,
            'meta_rows' => [
                'Periode'       => $periodLabel,
                'Spv/Manager'   => $spvLabel,
                'Jumlah Target' => (string) $targets->count() . ' baris',
                'Diunduh oleh'  => $user->name . ' (' . $role . ')',
                'Tanggal unduh' => now()->toDateTimeString(),
            ],
            'columns' => $columns,
            'rows'    => $rowsGen(),
        ]);

        $filename = sprintf(
            'sales_%s_%s.xls',
            $this->slug($project->name),
            $month ? sprintf('%04d-%02d', $year, $month) : (string) $year,
        );

        return $writer->download($filename);
    }

    /* ====================== Helpers ====================== */

    private function isManager(string $role): bool
    {
        return in_array($role, self::ROLES_MANAGER, true);
    }

    private function resolveMonthRange(string $monthStr): array
    {
        try {
            $start = Carbon::createFromFormat('Y-m', $monthStr)->startOfMonth();
        } catch (\Throwable) {
            $start = today()->startOfMonth();
        }
        return [$start, $start->copy()->endOfMonth()];
    }

    private function statusLabel(?string $status): string
    {
        if (! $status) return '';
        $enum = AttendanceStatus::tryFrom($status);
        return $enum?->label() ?? $status;
    }

    private function formatMinutes(?int $minutes): string
    {
        if (! $minutes) return '';
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return ($h > 0 ? "{$h}j " : '') . "{$m}m";
    }

    private function slug(string $s): string
    {
        $s = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $s));
        return trim($s, '-') ?: 'project';
    }
}
