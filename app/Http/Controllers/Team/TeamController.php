<?php

namespace App\Http\Controllers\Team;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\ManualRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\ManualRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BRD FR-002 Manager Role — halaman "Tim Saya" + approve/reject pengajuan tim.
 *
 * Hanya bisa diakses user yang menjadi manager_id minimal 1 karyawan.
 * Tidak menyentuh middleware role.in.project. Aturan otorisasi dilakukan
 * di controller (defense in depth).
 */
class TeamController extends Controller
{
    public function summary(Request $request): Response
    {
        $user = $request->user();
        $this->ensureManagerOrAbort($user);

        $reports = $user->reports()
            ->select('id', 'name', 'email', 'avatar_path', 'nik', 'phone')
            ->orderBy('name')
            ->get();

        $reportIds = $reports->pluck('id');

        $start = today()->startOfMonth();
        $end   = today()->endOfMonth();
        if ($request->filled('start')) $start = Carbon::parse($request->string('start')->toString())->startOfDay();
        if ($request->filled('end'))   $end   = Carbon::parse($request->string('end')->toString())->endOfDay();

        $projectFilter = $request->integer('project_id') ?: null;

        /* === Attendance today per reportee === */
        $todayAttendance = Attendance::whereIn('user_id', $reportIds)
            ->whereDate('date', today())
            ->when($projectFilter, fn ($q) => $q->where('project_id', $projectFilter))
            ->get(['user_id', 'project_id', 'status', 'check_in_at', 'check_out_at', 'break_in_at', 'break_out_at'])
            ->groupBy('user_id');

        /* === Activity & progress aggregate per reportee === */
        $activityAgg = Activity::whereIn('assigned_to', $reportIds)
            ->whereIn('status', ActivityStatus::activeForProgress())
            ->when($projectFilter, fn ($q) => $q->where('project_id', $projectFilter))
            ->selectRaw(
                "assigned_to as user_id, COUNT(*) as total, SUM(status = ?) as completed",
                [ActivityStatus::Completed->value]
            )
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('user_id');

        /* === Pending request per reportee === */
        $pendingAgg = ManualRequest::whereIn('user_id', $reportIds)
            ->where('status', ManualRequestStatus::Pending->value)
            ->when($projectFilter, fn ($q) => $q->where('project_id', $projectFilter))
            ->selectRaw('user_id, COUNT(*) as pending')
            ->groupBy('user_id')
            ->pluck('pending', 'user_id');

        /* === Project distinct list utk filter === */
        $projectsList = Project::whereIn('id', function ($q) use ($reportIds) {
            $q->select('project_id')->from('project_users')->whereIn('user_id', $reportIds);
        })
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $rows = $reports->map(function (User $r) use ($todayAttendance, $activityAgg, $pendingAgg) {
            $att = optional($todayAttendance->get($r->id))->first();
            $agg = $activityAgg->get($r->id);
            $total     = (int) ($agg->total ?? 0);
            $completed = (int) ($agg->completed ?? 0);

            return [
                'id'           => $r->id,
                'name'         => $r->name,
                'email'        => $r->email,
                'nik'          => $r->nik,
                'avatar_url'   => $r->avatar_path ? asset('storage/' . $r->avatar_path) : null,
                'today_status' => $att?->status ?? AttendanceStatus::Absent->value,
                'today_in'     => $att?->check_in_at?->format('H:i'),
                'today_out'    => $att?->check_out_at?->format('H:i'),
                'on_break'     => $att && $att->break_in_at && ! $att->break_out_at,
                'tasks_total'  => $total,
                'tasks_done'   => $completed,
                'task_percent' => $total > 0 ? (int) round($completed / $total * 100) : 0,
                'pending_req'  => (int) ($pendingAgg[$r->id] ?? 0),
            ];
        });

        $totals = [
            'reports'        => $reports->count(),
            'present_today'  => $rows->where('today_status', AttendanceStatus::Present->value)->count(),
            'on_break_now'   => $rows->where('on_break', true)->count(),
            'pending_total'  => (int) $rows->sum('pending_req'),
            'avg_progress'   => $rows->count() > 0
                ? (int) round($rows->avg('task_percent'))
                : 0,
        ];

        return Inertia::render('Team/Summary', [
            'rows'      => $rows,
            'totals'    => $totals,
            'projects'  => $projectsList,
            'filters'   => [
                'start'      => $start->toDateString(),
                'end'        => $end->toDateString(),
                'project_id' => $projectFilter,
            ],
        ]);
    }

    public function requests(Request $request): Response
    {
        $user = $request->user();
        $this->ensureManagerOrAbort($user);

        $reportIds = $user->reports()->pluck('users.id');
        $status    = $request->string('status', 'pending')->toString();

        $items = ManualRequest::with(['user:id,name,avatar_path,nik,manager_id', 'project:id,name', 'reviewer:id,name', 'files'])
            ->whereIn('user_id', $reportIds)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("FIELD(status,'pending','approved','rejected')")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Team/Requests', [
            'requests' => $items,
            'filters'  => ['status' => $status],
        ]);
    }

    public function approve(Request $request, ManualRequest $req): RedirectResponse
    {
        $user = $request->user();
        $this->ensureManagerOrAbort($user);
        $this->ensureOwnsReportee($user, $req);
        abort_unless($req->status === ManualRequestStatus::Pending->value, 422);

        if ($req->user_id === $user->id) {
            abort(403, 'Self-approval dilarang. Eskalasi ke HR/Admin.');
        }

        $note = $request->validate(['reviewer_note' => ['nullable', 'string', 'max:500']])['reviewer_note'] ?? null;

        DB::transaction(function () use ($req, $user, $note) {
            $req->update([
                'status'        => ManualRequestStatus::Approved->value,
                'reviewed_by'   => $user->id,
                'reviewed_at'   => now(),
                'reviewer_note' => $note,
            ]);

            $this->applyToAttendance($req);

            NotificationService::push(
                $req->user_id,
                'request.approved',
                'Pengajuan disetujui',
                "Pengajuan {$req->type} tanggal {$req->target_date->toDateString()} disetujui oleh manager.",
                route('team.requests'),
            );
        });

        return back()->with('success', 'Pengajuan disetujui.');
    }

    public function reject(Request $request, ManualRequest $req): RedirectResponse
    {
        $user = $request->user();
        $this->ensureManagerOrAbort($user);
        $this->ensureOwnsReportee($user, $req);
        abort_unless($req->status === ManualRequestStatus::Pending->value, 422);

        if ($req->user_id === $user->id) {
            abort(403, 'Tidak dapat reject pengajuan sendiri.');
        }

        $data = $request->validate(['reviewer_note' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($req, $user, $data) {
            $req->update([
                'status'        => ManualRequestStatus::Rejected->value,
                'reviewed_by'   => $user->id,
                'reviewed_at'   => now(),
                'reviewer_note' => $data['reviewer_note'],
            ]);

            NotificationService::push(
                $req->user_id,
                'request.rejected',
                'Pengajuan ditolak',
                "Pengajuan {$req->type} tanggal {$req->target_date->toDateString()} ditolak oleh manager.",
                route('team.requests'),
            );
        });

        return back()->with('success', 'Pengajuan ditolak.');
    }

    private function ensureManagerOrAbort(?User $user): void
    {
        abort_unless($user, 401);
        if ($user->is_super_admin) return;
        if (! config('movadone.features.manager_role')) abort(404);
        abort_unless($user->isManager(), 403, 'Anda bukan manager.');
    }

    private function ensureOwnsReportee(User $manager, ManualRequest $req): void
    {
        if ($manager->is_super_admin) return;
        abort_unless($manager->managesUser($req->user_id), 403, 'Pengajuan ini bukan dari karyawan Anda.');
    }

    /**
     * Sync attendance dari approval. Dipisah dari ManualRequestController agar
     * tidak menyentuh file existing. Logika identik.
     */
    private function applyToAttendance(ManualRequest $req): void
    {
        $attendance = \App\Models\Attendance::firstOrNew([
            'user_id'    => $req->user_id,
            'project_id' => $req->project_id,
            'date'       => $req->target_date->toDateString(),
        ]);

        match ($req->type) {
            \App\Enums\ManualRequestType::Sick->value  => $attendance->status = AttendanceStatus::Sick->value,
            \App\Enums\ManualRequestType::Leave->value => $attendance->status = AttendanceStatus::Leave->value,
            \App\Enums\ManualRequestType::Correction->value => $this->applyCorrection($attendance, $req),
            default => null,
        };

        if (! $attendance->created_by) {
            $attendance->created_by = $req->user_id;
        }
        $attendance->save();
    }

    private function applyCorrection(\App\Models\Attendance $attendance, ManualRequest $req): void
    {
        if ($req->correction_check_in) {
            $attendance->check_in_at = $req->target_date->copy()->setTimeFromTimeString($req->correction_check_in);
        }
        if ($req->correction_check_out) {
            $attendance->check_out_at = $req->target_date->copy()->setTimeFromTimeString($req->correction_check_out);
        }
        if ($attendance->check_in_at && $attendance->check_out_at) {
            $attendance->work_minutes = (int) $attendance->check_in_at->diffInMinutes($attendance->check_out_at);
        }
        $attendance->status = AttendanceStatus::Present->value;
    }
}
