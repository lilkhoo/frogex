<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectContextController extends Controller
{
    public function switch(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isMemberOf($project), 403);

        $request->session()->put('current_project_id', $project->id);

        return redirect()->route('project.dashboard', $project);
    }
}
