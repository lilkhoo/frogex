<?php

namespace App\Http\Controllers\Request;

use App\Enums\AttendanceStatus;
use App\Enums\ManualRequestStatus;
use App\Enums\ManualRequestType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Request\StoreManualRequest;
use App\Models\Attendance;
use App\Models\ManualRequest;
use App\Models\Project;
use App\Models\RequestFile;
use App\Services\LinkAttachmentValidator;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ManualRequestController extends Controller
{
    public function index(HttpRequest $request, Project $project): Response
    {
        $user = $request->user();
        $role = $user->effectiveRoleInProject($project);

        $query = ManualRequest::with(['user:id,name,avatar_path', 'reviewer:id,name', 'files'])
            ->where('project_id', $project->id);

        if (! in_array($role, ['admin_proyek', 'supervisor', 'super_admin'], true)) {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $items = $query->orderByRaw("FIELD(status,'pending','approved','rejected')")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Requests/Index', [
            'requests' => $items,
            'filters'  => ['status' => $status ?? ''],
            'role'     => $role,
        ]);
    }

    public function create(HttpRequest $request, Project $project): Response
    {
        return Inertia::render('Requests/Form');
    }

    public function store(StoreManualRequest $request, Project $project, LinkAttachmentValidator $linkValidator): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // Validasi links lebih dulu di luar transaction supaya bisa kembalikan field error per-row.
        $normalizedLinks = [];
        if (config('movadone.features.link_attachment') && ! empty($data['links'])) {
            foreach ((array) $data['links'] as $i => $row) {
                if (! is_array($row) || empty($row['url'])) continue;
                $check = $linkValidator->validate($row['url']);
                if (! $check['valid']) {
                    return back()->withErrors(["links.{$i}.url" => $check['error']])->withInput();
                }
                $normalizedLinks[] = [
                    'url'   => $check['normalized'],
                    'label' => $row['label'] ?? null,
                ];
            }
        }

        $req = DB::transaction(function () use ($request, $project, $user, $data, $normalizedLinks) {
            $req = ManualRequest::create([
                'user_id'              => $user->id,
                'project_id'           => $project->id,
                'type'                 => $data['type'],
                'target_date'          => $data['target_date'],
                'reason'               => $data['reason'],
                'correction_check_in'  => $data['correction_check_in'] ?? null,
                'correction_check_out' => $data['correction_check_out'] ?? null,
                'status'               => ManualRequestStatus::Pending->value,
            ]);

            foreach ((array) $request->file('files', []) as $file) {
                $name = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs("requests/{$req->id}", $name, 'local');

                RequestFile::create([
                    'manual_request_id' => $req->id,
                    'type'              => 'file',
                    'path'              => $path,
                    'original_name'     => $file->getClientOriginalName(),
                    'mime'              => $file->getMimeType(),
                    'size_bytes'        => $file->getSize(),
                    'uploaded_by'       => $user->id,
                ]);
            }

            foreach ($normalizedLinks as $link) {
                RequestFile::create([
                    'manual_request_id' => $req->id,
                    'type'              => 'link',
                    'url'               => $link['url'],
                    'label'             => $link['label'],
                    'uploaded_by'       => $user->id,
                ]);
            }

            // Approver hanya yang aktif. User nonaktif tidak menerima notifikasi.
            $approvers = $project->supervisors()->where('users.is_active', true)->get()
                ->merge($project->admins()->where('users.is_active', true)->get())
                ->unique('id');

            // BRD FR-002: notifikasi juga ke manager langsung jika ada (dan aktif)
            if ($user->manager_id && $user->manager?->is_active) {
                $approvers = $approvers->merge([$user->manager])->filter()->unique('id');
            }

            NotificationService::pushMany(
                $approvers,
                'request.submitted',
                'Pengajuan baru menunggu persetujuan',
                "{$user->name} mengajukan {$data['type']} untuk {$data['target_date']}",
                route('requests.show', [$project, $req]),
            );

            return $req;
        });

        return redirect()->route('requests.show', [$project, $req])
            ->with('success', 'Pengajuan berhasil dikirim, menunggu persetujuan.');
    }

    public function show(HttpRequest $request, Project $project, ManualRequest $req): Response
    {
        abort_unless($req->project_id === $project->id, 404);

        $user = $request->user();
        $role = $user->effectiveRoleInProject($project);
        $allowed = $req->user_id === $user->id
            || in_array($role, ['admin_proyek', 'supervisor', 'super_admin'], true);
        abort_unless($allowed, 403);

        $req->load(['user:id,name,avatar_path,nik', 'reviewer:id,name', 'files']);

        return Inertia::render('Requests/Show', [
            'request' => $req,
            'role'    => $role,
        ]);
    }

    public function approve(HttpRequest $request, Project $project, ManualRequest $req): RedirectResponse
    {
        abort_unless($req->project_id === $project->id, 404);
        abort_unless($req->status === ManualRequestStatus::Pending->value, 422);

        $user = $request->user();
        // BRD BR-06: self-approval dilarang. Eskalasi ke HR/Admin.
        if ($req->user_id === $user->id && ! $user->is_super_admin) {
            abort(403, 'Self-approval dilarang. Pengajuan Anda harus disetujui oleh atasan/HR.');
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
                "Pengajuan {$req->type} tanggal {$req->target_date->toDateString()} disetujui.",
                route('requests.show', [$req->project_id, $req->id]),
            );
        });

        return back()->with('success', 'Pengajuan disetujui.');
    }

    public function reject(HttpRequest $request, Project $project, ManualRequest $req): RedirectResponse
    {
        abort_unless($req->project_id === $project->id, 404);
        abort_unless($req->status === ManualRequestStatus::Pending->value, 422);

        $user = $request->user();
        if ($req->user_id === $user->id && ! $user->is_super_admin) {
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
                "Pengajuan {$req->type} tanggal {$req->target_date->toDateString()} ditolak.",
                route('requests.show', [$req->project_id, $req->id]),
            );
        });

        return back()->with('success', 'Pengajuan ditolak.');
    }

    private function applyToAttendance(ManualRequest $req): void
    {
        $attendance = Attendance::firstOrNew([
            'user_id'    => $req->user_id,
            'project_id' => $req->project_id,
            'date'       => $req->target_date->toDateString(),
        ]);

        match ($req->type) {
            ManualRequestType::Sick->value  => $attendance->status = AttendanceStatus::Sick->value,
            ManualRequestType::Leave->value => $attendance->status = AttendanceStatus::Leave->value,
            ManualRequestType::Correction->value => $this->applyCorrection($attendance, $req),
            default => null,
        };

        if (! $attendance->created_by) {
            $attendance->created_by = $req->user_id;
        }
        $attendance->save();

        $this->bustDashboardCache($req->project_id);
    }

    private function applyCorrection(Attendance $attendance, ManualRequest $req): void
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

    private function bustDashboardCache(int $projectId): void
    {
        foreach (['day', 'week', 'month'] as $period) {
            Cache::forget("proj:{$projectId}:dash:mgr:{$period}:" . today()->toDateString());
        }
        Cache::forget('admin:dashboard:' . today()->toDateString());
    }
}
