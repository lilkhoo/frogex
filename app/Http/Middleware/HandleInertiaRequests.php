<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),

            'auth' => [
                'user' => $user ? [
                    'id'              => $user->id,
                    'name'            => $user->name,
                    'email'           => $user->email,
                    'phone'           => $user->phone,
                    'nik'             => $user->nik,
                    'avatar_url'      => $user->avatar_url,
                    'is_super_admin'  => (bool) $user->is_super_admin,
                    'is_manager'      => $user->isManager(),
                    'bypass_geofence' => (bool) $user->bypass_geofence,
                ] : null,
            ],

            'features' => fn () => [
                'link_attachment'  => (bool) config('movadone.features.link_attachment'),
                'project_progress' => (bool) config('movadone.features.project_progress'),
                'manager_role'     => (bool) config('movadone.features.manager_role'),
                'break_attendance' => (bool) config('movadone.features.break_attendance'),
                'geofence_enforce' => (bool) config('movadone.features.geofence_enforce'),
                'geofence_mode'    => (string) config('movadone.attendance.geofence_mode', 'warning'),
            ],

            'projectContext' => fn () => $this->resolveProjectContext($request),

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
                'info'    => fn () => $request->session()->get('info'),
            ],

            'unreadNotificationCount' => fn () => $user
                ? $user->notifications()->whereNull('read_at')->count()
                : 0,

            'ziggy' => fn () => [
                'location' => $request->url(),
            ],
        ];
    }

    protected function resolveProjectContext(Request $request): ?array
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $project = $request->route('project');
        if (! $project instanceof \App\Models\Project) {
            $projectId = session('current_project_id');
            if ($projectId) {
                $project = \App\Models\Project::find($projectId);
            }
        }

        $memberships = $user->projects()
            ->orderBy('name')
            ->get(['projects.id', 'projects.name', 'projects.status'])
            ->map(fn ($p) => [
                'id'     => $p->id,
                'name'   => $p->name,
                'status' => $p->status,
                'role'   => $p->pivot->role,
            ])
            ->values();

        if (! $project && $memberships->isNotEmpty()) {
            $first = $memberships->first();
            $project = \App\Models\Project::find($first['id']);
        }

        if (! $project) {
            return [
                'current'      => null,
                'memberships'  => $memberships,
                'effectiveRole'=> $user->is_super_admin ? 'super_admin' : null,
            ];
        }

        $effectiveRole = $user->is_super_admin
            ? 'super_admin'
            : optional($project->users()->where('users.id', $user->id)->first())->pivot?->role;

        return [
            'current' => [
                'id'        => $project->id,
                'name'      => $project->name,
                'status'    => $project->status,
                'address'   => $project->address,
                'latitude'  => $project->latitude,
                'longitude' => $project->longitude,
                'radius_m'  => $project->radius_m,
            ],
            'memberships'   => $memberships,
            'effectiveRole' => $effectiveRole,
        ];
    }
}
