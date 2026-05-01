<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->toString();
        $query = User::query();
        if ($q) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('nik', 'like', "%{$q}%");
            });
        }
        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users'   => $users,
            'filters' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Form', ['mode' => 'create', 'user' => null]);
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
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = true;
        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'User dibuat.');
    }

    public function show(User $user): Response
    {
        $user->load('projects:id,name');
        return Inertia::render('Admin/Users/Show', ['user' => $user]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Admin/Users/Form', ['mode' => 'edit', 'user' => $user]);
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
        return back()->with('success', 'User dinonaktifkan (soft delete).');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $user->update(['is_active' => ! $user->is_active]);
        return back()->with('success', $user->is_active ? 'User diaktifkan.' : 'User dinonaktifkan.');
    }
}
