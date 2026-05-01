<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\SaveProjectRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class ProjectSettingController extends Controller
{
    public function update(SaveProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());
        return back()->with('success', 'Pengaturan proyek berhasil disimpan.');
    }
}
