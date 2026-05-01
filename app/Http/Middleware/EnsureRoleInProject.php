<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleInProject
{
    /**
     * Usage: ->middleware('role.in.project:admin_proyek,supervisor')
     * super_admin selalu lolos.
     */
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        if ($user->is_super_admin) {
            return $next($request);
        }

        $project = $request->route('project');
        if (! $project instanceof Project) {
            $project = Project::find($project);
        }
        abort_unless($project, 404);

        $role = $user->roleInProject($project);
        if (! $role || ! in_array($role, $allowedRoles, true)) {
            abort(403, 'Peran Anda di proyek ini tidak diizinkan.');
        }

        return $next($request);
    }
}
