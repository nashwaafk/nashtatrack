<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Controller API Proyek.
 *
 * Menyediakan endpoint JSON untuk mengambil data proyek beserta relasi
 * klien, PM, dan daftar tugasnya:
 * 1. Filter data → pencarian kata kunci (q), status proyek, client_id, per_page
 * 2. Relasi data → client, pm, tasks (beserta assignee pada detail proyek)
 *
 * Route : GET /api/projects       → index() : daftar proyek + paginasi
 *         GET /api/projects/{id}  → show()  : detail satu proyek + tugas & assignee
 */
class ProjectApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', Project::STATUSES)],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $projects = Project::query()
            ->with(['client', 'pm', 'tasks'])
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('code', 'like', "%{$s}%")))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['client_id'] ?? null, fn ($q, $c) => $q->where('client_id', $c))
            ->orderBy('code')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ProjectResource::collection($projects);
    }

    public function show(Project $project): ProjectResource
    {
        return new ProjectResource($project->load(['client', 'pm', 'tasks.assignee']));
    }
}