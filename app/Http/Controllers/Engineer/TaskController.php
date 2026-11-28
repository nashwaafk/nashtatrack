<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskProgressRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    /** Daftar tugas saya + pencarian, filter, urutan (fitur wajib 07) */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status', 'Semua');
        $sort = $request->query('sort', 'due');

        $tasks = Task::with('project')
            ->where('assignee_id', $request->user()->id)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhereHas('project', fn ($p) => $p->where('name', 'like', "%{$q}%"))))
            ->when($status !== 'Semua', fn ($query) => $query->where('status', $status))
            ->when($sort === 'progress', fn ($query) => $query->orderByDesc('progress'))
            ->when($sort === 'est', fn ($query) => $query->orderByDesc('est_hours'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->orderBy('due_date')
            ->get();

        return view('engineer.tasks.index', compact('tasks', 'q', 'status', 'sort'));
    }

    public function edit(Request $request, Task $task): View
    {
        abort_unless($task->assignee_id === $request->user()->id, 404);

        return view('engineer.tasks.edit', ['task' => $task->load('project')]);
    }

    public function update(TaskProgressRequest $request, Task $task): RedirectResponse
    {
        if ($task->status === Task::VERIFIED) {
            return back()->with('error', 'Tugas sudah terverifikasi dan tidak dapat diubah.');
        }

        $data = $request->validated();
        $hasIssue = $request->boolean('has_issue');

        if ($request->hasFile('evidence')) {
            $task->evidence_path = $request->file('evidence')->store('evidence', 'public');
        }

        $task->fill([
            'progress' => $data['progress'],
            'description' => $data['description'],
            'issue' => $hasIssue ? $data['issue'] : null,
            'urgency' => $hasIssue ? $data['urgency'] : null,
            // Alur status tugas: 100% → menunggu verifikasi PM
            'status' => (int) $data['progress'] === 100 ? Task::WAITING : Task::IN_PROGRESS,
            'last_activity_at' => today(),
        ])->save();

        return redirect()->route('engineer.tasks.index')
            ->with('success', "Tugas diperbarui. Status: {$task->status}.");
    }
}
