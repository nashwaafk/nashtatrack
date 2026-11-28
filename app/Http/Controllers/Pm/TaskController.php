<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** PM menugaskan tugas ke Engineer di dalam sebuah proyek */
class TaskController extends Controller
{
    public function create(Project $project): View
    {
        return view('pm.tasks.form', [
            'project' => $project,
            'task' => new Task([
                'due_date' => $project->end_date->lt(today()) ? $project->end_date : today()->addWeek()->min($project->end_date),
                'est_hours' => 8,
            ]),
            'engineers' => User::engineers()->orderBy('name')->get(),
            'budget' => $project->budgetInfo(),
        ]);
    }

    public function store(TaskRequest $request, Project $project): RedirectResponse
    {
        $task = $project->tasks()->create($request->validated() + [
            'status' => Task::ASSIGNED,
            'progress' => 0,
        ]);

        return redirect()->route('pm.projects.show', $project)
            ->with('success', "Tugas \"{$task->name}\" ditugaskan ke {$task->assignee->name}.");
    }

    public function edit(Project $project, Task $task): View
    {
        return view('pm.tasks.form', [
            'project' => $project,
            'task' => $task,
            'engineers' => User::engineers()->orderBy('name')->get(),
            'budget' => $project->budgetInfo(),
        ]);
    }

    public function update(TaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return redirect()->route('pm.projects.show', $project)->with('success', 'Tugas diperbarui.');
    }

    public function destroy(Project $project, Task $task): RedirectResponse
    {
        if ($task->lines()->exists()) {
            return back()->with('error', 'Tugas sudah memiliki catatan jam di timesheet sehingga tidak dapat dihapus.');
        }
        if ($task->status === Task::VERIFIED) {
            return back()->with('error', 'Tugas terverifikasi tidak dapat dihapus.');
        }

        $task->delete();

        return redirect()->route('pm.projects.show', $project)->with('success', 'Tugas dihapus.');
    }
}
