<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->is_super_admin) {
            return redirect()->route('admin.dashboard');
        }

        $project = null;
        $sessionProjectId = $request->session()->get('current_project_id');
        if ($sessionProjectId) {
            $project = $user->projects()->where('projects.id', $sessionProjectId)->first();
        }

        if (! $project) {
            $project = $user->projects()->orderBy('projects.name')->first();
        }

        if (! $project) {
            return redirect()->route('profile.edit')->with('info', 'Anda belum tergabung di proyek manapun. Hubungi admin.');
        }

        return redirect()->route('project.dashboard', $project);
    }
}
