<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProjectAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        $project = $request->route('project');
        if (! $project instanceof Project) {
            $project = Project::find($project);
        }
        abort_unless($project, 404);

        if (! $user->isMemberOf($project)) {
            abort(403, 'Anda tidak tergabung di proyek ini.');
        }

        $request->session()->put('current_project_id', $project->id);

        return $next($request);
    }
}
