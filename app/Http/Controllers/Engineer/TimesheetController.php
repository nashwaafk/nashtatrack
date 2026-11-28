<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Requests\TimesheetRequest;
use App\Models\Task;
use App\Models\Timesheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * TRANSAKSI INTI (fitur wajib 04) — sisi Engineer.
 */
class TimesheetController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'Semua');
        $sort = $request->query('sort', 'new');

        $timesheets = $request->user()->timesheets()
            ->with('lines')
            ->when($status !== 'Semua', fn ($q) => $q->where('status', $status))
            ->when($sort === 'old', fn ($q) => $q->orderBy('work_date'), fn ($q) => $q->orderByDesc('work_date'))
            ->paginate(10)->withQueryString();

        return view('engineer.timesheets.index', [
            'timesheets' => $timesheets,
            'status' => $status,
            'sort' => $sort,
            'weekHours' => $request->user()->hoursBetween(),
            'weekApproved' => $request->user()->hoursBetween(statuses: [Timesheet::APPROVED]),
            'capacity' => config('nashtatrack.week_capacity'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('engineer.timesheets.form', $this->formData($request, new Timesheet(['work_date' => today()])));
    }

    public function store(TimesheetRequest $request): RedirectResponse
    {
        $timesheet = DB::transaction(function () use ($request) {
            $timesheet = $request->user()->timesheets()->create($this->headerData($request));
            $timesheet->lines()->createMany($this->lineData($request));

            return $timesheet;
        });

        return redirect()->route('engineer.timesheets.index')
            ->with('success', $this->savedMessage($timesheet->refresh()));
    }

    public function show(Request $request, Timesheet $timesheet): View
    {
        $this->ensureOwner($request, $timesheet);
        $timesheet->load('lines.task.project', 'reviewer');

        return view('engineer.timesheets.show', compact('timesheet'));
    }

    public function edit(Request $request, Timesheet $timesheet): View|RedirectResponse
    {
        $this->ensureOwner($request, $timesheet);

        if (! $timesheet->isEditable()) {
            return back()->with('error', 'Timesheet yang sudah diajukan/disetujui tidak dapat diubah.');
        }

        return view('engineer.timesheets.form', $this->formData($request, $timesheet->load('lines')));
    }

    public function update(TimesheetRequest $request, Timesheet $timesheet): RedirectResponse
    {
        $this->ensureOwner($request, $timesheet);
        abort_unless($timesheet->isEditable(), 403, 'Timesheet tidak dapat diubah.');

        DB::transaction(function () use ($request, $timesheet) {
            $timesheet->update($this->headerData($request));
            $timesheet->lines()->delete();
            $timesheet->lines()->createMany($this->lineData($request));
        });

        return redirect()->route('engineer.timesheets.index')
            ->with('success', $this->savedMessage($timesheet->refresh()));
    }

    public function destroy(Request $request, Timesheet $timesheet): RedirectResponse
    {
        $this->ensureOwner($request, $timesheet);

        if ($timesheet->status !== Timesheet::DRAFT) {
            return back()->with('error', 'Hanya timesheet Draft yang dapat dihapus.');
        }

        $timesheet->delete();

        return redirect()->route('engineer.timesheets.index')->with('success', 'Draft timesheet dihapus.');
    }

    /* ---------------- helper ---------------- */

    private function ensureOwner(Request $request, Timesheet $timesheet): void
    {
        abort_unless($timesheet->user_id === $request->user()->id, 404);
    }

    private function headerData(TimesheetRequest $request): array
    {
        $submit = $request->input('action') === 'submit';

        return [
            'work_date' => $request->input('work_date'),
            'note' => $request->input('note'),
            'status' => $submit ? Timesheet::SUBMITTED : Timesheet::DRAFT,
            'submitted_at' => $submit ? now() : null,
            'review_note' => $submit ? null : $request->route('timesheet')?->review_note,
        ];
    }

    private function lineData(TimesheetRequest $request): array
    {
        return collect($request->validated('lines'))->map(fn ($line) => [
            'task_id' => (int) $line['task_id'],
            'hours' => (float) $line['hours'],
            'activity' => trim($line['activity']),
        ])->all();
    }

    private function savedMessage(Timesheet $timesheet): string
    {
        return $timesheet->status === Timesheet::SUBMITTED
            ? "{$timesheet->number} diajukan ke PM (".jam($timesheet->totalHours()).').'
            : "{$timesheet->number} disimpan sebagai Draft.";
    }

    /** Data untuk form: daftar tugas aktif + sisa anggaran proyek (untuk hitung otomatis di JS) */
    private function formData(Request $request, Timesheet $timesheet): array
    {
        $tasks = Task::with('project')
            ->where('assignee_id', $request->user()->id)
            ->where('status', '!=', Task::VERIFIED)
            ->orderBy('due_date')->get();

        $taskMeta = $tasks->mapWithKeys(fn ($t) => [$t->id => [
            'project' => $t->project->name,
            'left' => $t->project->budgetInfo()['left'],
        ]]);

        $previousWeekHours = $request->user()->hoursBetween();
        if ($timesheet->exists && $timesheet->status === Timesheet::SUBMITTED) {
            $previousWeekHours -= $timesheet->totalHours();
        }

        return [
            'timesheet' => $timesheet,
            'tasks' => $tasks,
            'taskMeta' => $taskMeta,
            'weekHours' => $previousWeekHours,
            'capacity' => config('nashtatrack.week_capacity'),
            'dailyMax' => config('nashtatrack.daily_max'),
        ];
    }
}
