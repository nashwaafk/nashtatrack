<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Verifikasi hasil pekerjaan: Menunggu Verifikasi → Terverifikasi | Revisi */
class TaskVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Task::WAITING);

        $tasks = Task::with('project', 'assignee')
            ->when($status !== 'Semua', fn ($q) => $q->where('status', $status),
                fn ($q) => $q->whereIn('status', [Task::WAITING, Task::REVISION]))
            ->orderBy('due_date')->get();

        return view('pm.verification.index', compact('tasks', 'status'));
    }

    public function show(Task $task): View
    {
        return view('pm.verification.show', ['task' => $task->load('project', 'assignee')]);
    }

    public function approve(Request $request, Task $task): RedirectResponse
    {
        if ($task->status !== Task::WAITING) {
            return back()->with('error', 'Hanya tugas berstatus Menunggu Verifikasi yang dapat disetujui.');
        }

        $task->update(['status' => Task::VERIFIED, 'review_note' => null]);

        // Diverifikasi dari dashboard → kembali ke dashboard
        return redirect()->route($request->input('from') === 'dashboard' ? 'dashboard' : 'pm.verification.index')
            ->with('success', "\"{$task->name}\" terverifikasi.");
    }

    public function revise(Request $request, Task $task): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:500']]);

        if ($task->status !== Task::WAITING) {
            return back()->with('error', 'Hanya tugas berstatus Menunggu Verifikasi yang dapat direvisi.');
        }

        $task->update([
            'status' => Task::REVISION,
            'review_note' => $data['review_note'],
            'progress' => min($task->progress, 90),
        ]);

        return redirect()->route('pm.verification.index')->with('success', 'Tugas dikembalikan ke Engineer dengan status Revisi.');
    }
}
