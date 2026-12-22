<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller CRUD master data Proyek (fitur wajib 03) — khusus peran Project Manager.
 *
 * Route (Route::resource 'projects') dengan prefix /pm:
 *   GET    /pm/projects              → index()   : daftar proyek + cari & filter status
 *   GET    /pm/projects/create       → create()  : form tambah proyek
 *   POST   /pm/projects              → store()   : simpan proyek baru          (Create)
 *   GET    /pm/projects/{id}         → show()    : detail proyek + tugas       (Read)
 *   GET    /pm/projects/{id}/edit    → edit()    : form ubah proyek
 *   PUT    /pm/projects/{id}         → update()  : simpan perubahan            (Update)
 *   DELETE /pm/projects/{id}         → destroy() : hapus proyek + tugasnya     (Delete)
 */
class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status', 'Semua');

        $projects = Project::with('client', 'tasks')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('name', 'like', "%{$q}%")
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%"))))
            ->when($status !== 'Semua', fn ($query) => $query->where('status', $status))
            ->orderBy('code')   // urut sesuai ID proyek: PRJ-001, PRJ-002, ...
            ->get();

        return view('pm.projects.index', compact('projects', 'q', 'status'));
    }

    public function create(): View
    {
        return view('pm.projects.form', [
            'project' => new Project([
                'code' => Project::nextCode(), 'status' => 'Direncanakan',
                'start_date' => today(), 'end_date' => today()->addMonths(2),
                'contract_value' => 0,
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
            'schedule' => $project->scheduleInfo(),
            'health' => $project->healthInfo(),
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

        \Illuminate\Support\Facades\DB::transaction(function () use ($project, $taskIds) {
            $project->tasks()->delete();
            $project->delete();
        });

        return redirect()->route('pm.projects.index')
            ->with('success', "Proyek {$project->code} beserta {$taskIds->count()} tugas dan laporan hariannya dihapus.");
    }
}
