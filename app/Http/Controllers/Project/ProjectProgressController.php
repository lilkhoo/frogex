<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * BRD FR-001 §7: GET /api/projects/{id}/progress
 * Endpoint baru terpisah, response < 300ms (1 agregat query).
 */
class ProjectProgressController extends Controller
{
    public function show(Request $request, Project $project): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($user->is_super_admin || $user->isMemberOf($project), 403);

        return response()->json([
            'project_id' => $project->id,
            'progress'   => $project->progressStats(),
        ]);
    }
}
