<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectMemberController extends Controller
{
    public function index(Request $request, Project $project): Response
    {
        $members = $project->members()
            ->with('user:id,name,email,avatar_path,nik')
            ->orderBy('role')
            ->get()
            ->map(fn ($m) => [
                'id'         => $m->id,
                'user_id'    => $m->user_id,
                'name'       => $m->user->name,
                'email'      => $m->user->email,
                'nik'        => $m->user->nik,
                'avatar_url' => $m->user->avatar_path ? asset('storage/' . $m->user->avatar_path) : null,
                'role'       => $m->role,
                'assigned_at'=> $m->assigned_at?->toDateTimeString(),
            ]);

        $existingIds = $project->users()->pluck('users.id');
        $invitable = User::whereNotIn('id', $existingIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'email', 'nik']);

        return Inertia::render('Project/Members', [
            'project'   => $project->only(['id', 'name']),
            'members'   => $members,
            'invitable' => $invitable,
        ]);
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id'), Rule::unique('project_users', 'user_id')->where('project_id', $project->id)],
            'role'    => ['required', Rule::in(['admin_proyek', 'supervisor', 'karyawan'])],
        ]);

        ProjectUser::create([
            'project_id'  => $project->id,
            'user_id'     => $data['user_id'],
            'role'        => $data['role'],
            'assigned_at' => now(),
        ]);

        return back()->with('success', 'Anggota ditambahkan.');
    }

    public function update(Request $request, Project $project, ProjectUser $member): RedirectResponse
    {
        abort_unless($member->project_id === $project->id, 404);

        $data = $request->validate([
            'role' => ['required', Rule::in(['admin_proyek', 'supervisor', 'karyawan'])],
        ]);

        $member->update($data);

        return back()->with('success', 'Peran anggota diperbarui.');
    }

    public function destroy(Request $request, Project $project, ProjectUser $member): RedirectResponse
    {
        abort_unless($member->project_id === $project->id, 404);

        if ($member->user_id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa mengeluarkan diri sendiri.');
        }

        $member->delete();

        return back()->with('success', 'Anggota dikeluarkan dari proyek.');
    }
}
