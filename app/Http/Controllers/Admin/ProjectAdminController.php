<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\SaveProjectRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->toString();
        $status = $request->string('status')->toString();

        $query = Project::query()->withCount(['users', 'activities']);

        if ($q)      $query->where('name', 'like', "%{$q}%");
        if ($status) $query->where('status', $status);

        $projects = $query->orderBy('name')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Projects/Index', [
            'projects' => $projects,
            'filters'  => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Projects/Form', ['mode' => 'create', 'project' => null]);
    }

    public function store(SaveProjectRequest $request): RedirectResponse
    {
        $project = Project::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.projects.index')->with('success', "Proyek {$project->name} dibuat.");
    }

    public function edit(Project $project): Response
    {
        return Inertia::render('Admin/Projects/Form', ['mode' => 'edit', 'project' => $project]);
    }

    public function update(SaveProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());
        return redirect()->route('admin.projects.index')->with('success', "Proyek {$project->name} diperbarui.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();
        return back()->with('success', 'Proyek dihapus (soft delete).');
    }
}
