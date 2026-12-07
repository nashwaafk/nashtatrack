<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CRUD master data Proyek (fitur wajib 03) */
class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status', 'Semua');
        $sort = $request->query('sort', 'due');

        $projects = Project::with('client', 'tasks')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('name', 'like', "%{$q}%")
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%"))))
            ->when($status !== 'Semua', fn ($query) => $query->where('status', $status))
            ->get();

        // Urutan berdasarkan nilai hasil perhitungan dilakukan di collection
        $projects = match ($sort) {
            'budget' => $projects->sortBy(fn ($p) => $p->budgetInfo()['left']),
            'progress' => $projects->sortByDesc(fn ($p) => $p->weightedProgress()),
            'contract' => $projects->sortByDesc('contract_value'),
            'name' => $projects->sortBy('name'),
            default => $projects->sortBy('end_date'),
        };

        return view('pm.projects.index', compact('projects', 'q', 'status', 'sort'));
    }

    public function create(): View
    {
        return view('pm.projects.form', [
            'project' => new Project([
                'code' => Project::nextCode(), 'status' => 'Direncanakan',
                'start_date' => today(), 'end_date' => today()->addMonths(2),
                'budget_hours' => 80, 'contract_value' => 0,
            ]),
            'clients' => Client::orderBy('name')->get(),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $project = Project::create($request->validated() + ['pm_id' => $request->user()->id]);

        return redirect()->route('pm.projects.show', $project)->with('success', 'Proyek baru berhasil ditambahkan.');
    }

    public function show(Project $project): View
    {
        $project->load('client', 'pm', 'tasks.assignee');

        return view('pm.projects.show', [
            'project' => $project,
            'budget' => $project->budgetInfo(),
            'schedule' => $project->scheduleInfo(),
            'progress' => $project->weightedProgress(),
        ]);
    }

    public function edit(Project $project): View
    {
        return view('pm.projects.form', [
            'project' => $project,
            'clients' => Client::orderBy('name')->get(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        return redirect()->route('pm.projects.show', $project)->with('success', 'Perubahan proyek disimpan.');
    }

       public function destroy(Project $project): RedirectResponse
    {
        $taskIds = $project->tasks()->pluck('id');

        // Hapus berantai dalam satu transaksi: baris timesheet → timesheet kosong → tugas → proyek
        \Illuminate\Support\Facades\DB::transaction(function () use ($project, $taskIds) {
            $timesheetIds = \App\Models\TimesheetLine::whereIn('task_id', $taskIds)->pluck('timesheet_id')->unique();

            // 1. Hapus hanya baris jam kerja milik tugas di proyek ini
            \App\Models\TimesheetLine::whereIn('task_id', $taskIds)->delete();

            // 2. Timesheet yang jadi kosong ikut dihapus (yang masih berisi proyek lain tetap aman)
            \App\Models\Timesheet::whereIn('id', $timesheetIds)->whereDoesntHave('lines')->delete();

            // 3. Hapus tugas, lalu proyeknya
            $project->tasks()->delete();
            $project->delete();
        });

        return redirect()->route('pm.projects.index')
            ->with('success', "Proyek {$project->code} beserta {$taskIds->count()} tugas dan catatan jam timesheet-nya dihapus.");
    }
}
