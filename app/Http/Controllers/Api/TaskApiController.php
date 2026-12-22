<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Controller API Tugas.
 *
 * Menyediakan endpoint JSON untuk mengambil data tugas beserta relasi
 * proyek dan penanggung jawabnya (assignee):
 * 1. Filter data → pencarian kata kunci (q), status tugas, project_id, per_page
 * 2. Hak akses   → Engineer hanya bisa melihat tugas miliknya sendiri
 *
 * Route : GET /api/tasks       → index() : daftar tugas + paginasi
 *         GET /api/tasks/{id}  → show()  : detail satu tugas + proyek & assignee
 */
class TaskApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', Task::STATUSES)],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $tasks = Task::query()
            ->with(['project', 'assignee'])
            ->when($request->user()->role === 'engineer', fn ($q) => $q->where('assignee_id', $request->user()->id))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['project_id'] ?? null, fn ($q, $p) => $q->where('project_id', $p))
            ->orderBy('due_date')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return TaskResource::collection($tasks);
    }

    public function show(Request $request, Task $task): TaskResource
    {
        // Engineer tidak boleh melihat tugas milik orang lain
        abort_if($request->user()->role === 'engineer' && $task->assignee_id !== $request->user()->id, 404);

        return new TaskResource($task->load(['project', 'assignee']));
    }
}