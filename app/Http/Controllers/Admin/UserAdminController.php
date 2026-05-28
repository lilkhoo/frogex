<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InactiveReason;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $q      = $request->string('q')->toString();
        $status = $request->string('status')->toString(); // '', 'active', 'inactive'

        $query = User::query()->select([
            'id', 'name', 'email', 'nik', 'avatar_path',
            'is_super_admin', 'is_active', 'inactive_reason', 'deactivated_at',
        ]);

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('nik', 'like', "%{$q}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        // Agregat status (untuk angka di filter pill) — 1 query
        $counts = User::selectRaw('
            SUM(is_active = 1) as active,
            SUM(is_active = 0) as inactive,
            COUNT(*) as total
        ')->first();

        return Inertia::render('Admin/Users/Index', [
            'users'           => $users,
            'filters'         => ['q' => $q, 'status' => $status],
            'counts'          => [
                'all'      => (int) $counts->total,
                'active'   => (int) $counts->active,
                'inactive' => (int) $counts->inactive,
            ],
            'inactiveReasons' => InactiveReason::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Form', [
            'mode' => 'create',
            'user' => null,
            'inactiveReasons' => InactiveReason::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'email'          => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'nik'            => ['nullable', 'string', 'max:50', 'unique:users,nik'],
            'is_super_admin' => ['boolean'],
            'password'       => ['required', 'confirmed', Password::min(8)],
        ]);
        $data['password']  = Hash::make($data['password']);
        $data['is_active'] = true;
        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'User dibuat.');
    }

    public function show(User $user): Response
    {
        $user->load([
            'projects:id,name',
            'deactivator:id,name',
        ]);

        $payload = $user->toArray();
        // Sertakan label alasan untuk konsumsi frontend (tanpa harus map ulang).
        $payload['inactive_reason_label'] = $user->inactive_reason?->label();

        return Inertia::render('Admin/Users/Show', [
            'user'            => $payload,
            'inactiveReasons' => InactiveReason::options(),
        ]);
    }

    public function edit(User $user): Response
    {
        $user->load('deactivator:id,name');

        $payload = $user->toArray();
        $payload['inactive_reason_label'] = $user->inactive_reason?->label();

        return Inertia::render('Admin/Users/Form', [
            'mode'            => 'edit',
            'user'            => $payload,
            'inactiveReasons' => InactiveReason::options(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'email'          => ['required', 'email', 'max:160', Rule::unique('users')->ignore($user->id)],
            'phone'          => ['nullable', 'string', 'max:30'],
            'nik'            => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'is_super_admin' => ['boolean'],
            'password'       => ['nullable', 'confirmed', Password::min(8)],
        ]);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('success', 'User diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is_super_admin) {
            return back()->with('error', 'Tidak bisa menghapus Super Admin.');
        }
        $user->delete();
        return back()->with('success', 'User dihapus (soft delete).');
    }

    /**
     * Toggle status karyawan dengan audit trail.
     * - Nonaktifkan: butuh `reason` (enum InactiveReason). Set deactivated_at, deactivated_by.
     * - Aktifkan: clear semua field audit.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is_super_admin && $user->is_active) {
            return back()->with('error', 'Tidak bisa menonaktifkan Super Admin.');
        }
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        if ($user->is_active) {
            // Akan dinonaktifkan — wajib alasan.
            $data = $request->validate([
                'reason' => ['required', Rule::in(InactiveReason::values())],
            ]);

            DB::transaction(function () use ($user, $data, $request) {
                $user->update([
                    'is_active'       => false,
                    'inactive_reason' => $data['reason'],
                    'deactivated_at'  => now(),
                    'deactivated_by'  => $request->user()->id,
                ]);
            });

            return back()->with('success', 'User dinonaktifkan.');
        }

        // Akan diaktifkan kembali — clear audit.
        DB::transaction(function () use ($user) {
            $user->update([
                'is_active'       => true,
                'inactive_reason' => null,
                'deactivated_at'  => null,
                'deactivated_by'  => null,
            ]);
        });

        return back()->with('success', 'User diaktifkan.');
    }
}
