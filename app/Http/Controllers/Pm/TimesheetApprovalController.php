<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Timesheet;
use App\Services\TimesheetApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** TRANSAKSI INTI — sisi PM: menyetujui / menolak timesheet */
class TimesheetApprovalController extends Controller
{
    public function __construct(private TimesheetApprovalService $service)
    {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status', Timesheet::SUBMITTED);
        $sort = $request->query('sort', 'new');

        $timesheets = Timesheet::with('user', 'lines.task.project')
            ->where('status', '!=', Timesheet::DRAFT)          // draft milik Engineer tidak terlihat
            ->when($status !== 'Semua', fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                ->orWhereHas('lines.task.project', fn ($p) => $p->where('name', 'like', "%{$q}%"))))
            ->when($sort === 'old', fn ($query) => $query->orderBy('work_date'), fn ($query) => $query->orderByDesc('work_date'))
            ->get();

        if ($sort === 'hours') {
            $timesheets = $timesheets->sortByDesc(fn ($t) => $t->totalHours());
        }

        return view('pm.timesheets.index', [
            'timesheets' => $timesheets,
            'q' => $q, 'status' => $status, 'sort' => $sort,
            'waitingCount' => Timesheet::where('status', Timesheet::SUBMITTED)->count(),
            'lowBudgetCount' => Project::all()->filter(fn ($p) => $p->budgetInfo()['state'] !== 'Aman')->count(),
        ]);
    }

    public function show(Timesheet $timesheet): View
    {
        abort_if($timesheet->status === Timesheet::DRAFT, 404);
        $timesheet->load('user', 'reviewer', 'lines.task.project');

        $impact = $timesheet->projectImpact();

        return view('pm.timesheets.show', [
            'timesheet' => $timesheet,
            'impact' => $impact,
            'blocked' => $impact->contains(fn ($row) => $row['after'] < 0),
        ]);
    }

    public function approve(Request $request, Timesheet $timesheet): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        $this->service->approve($timesheet, $request->user(), $data['review_note'] ?? null);

        // Disetujui dari dashboard → kembali ke dashboard
        return redirect()->route($request->input('from') === 'dashboard' ? 'dashboard' : 'pm.timesheets.index')->with('success',
            "{$timesheet->number} disetujui. Anggaran jam proyek berkurang ".jam($timesheet->totalHours()).'.');
    }

    public function reject(Request $request, Timesheet $timesheet): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:500']],
            ['review_note.required' => 'Alasan penolakan wajib diisi.']);

        $this->service->reject($timesheet, $request->user(), $data['review_note']);

        return redirect()->route('pm.timesheets.index')->with('success', "{$timesheet->number} dikembalikan ke Engineer.");
    }
}