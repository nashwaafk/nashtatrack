<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use App\Services\OvertimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** TRANSAKSI INTI — sisi PM: menyetujui / menolak pengajuan lembur */
class OvertimeApprovalController extends Controller
{
    public function __construct(private OvertimeService $service)
    {
    }

    public function index(Request $request): View
    {
        $this->service->syncPast();

        $q = trim((string) $request->query('q'));
        $status = $request->query('status', Overtime::SUBMITTED);
        $sort = $request->query('sort', 'date');

        $overtimes = Overtime::with('user', 'project')
            ->when($status !== 'Semua', fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                ->orWhereHas('project', fn ($p) => $p->where('name', 'like', "%{$q}%"))))
            ->when($sort === 'hours', fn ($query) => $query->orderByDesc('planned_hours'),
                fn ($query) => $query->orderBy('work_date'))
            ->get();

        return view('pm.overtimes.index', [
            'overtimes' => $overtimes,
            'q' => $q, 'status' => $status, 'sort' => $sort,
            'waitingCount' => Overtime::where('status', Overtime::SUBMITTED)->count(),
            'weekTeamHours' => Overtime::where('day_type', 'Hari kerja')->whereIn('status', Overtime::COUNTED)
                ->whereDate('work_date', '>=', today()->startOfWeek()->toDateString())
                ->whereDate('work_date', '<=', today()->endOfWeek()->toDateString())
                ->get()->sum(fn ($o) => $o->countedHours()),
        ]);
    }

    public function show(Overtime $overtime): View
    {
        $overtime->load('user', 'project', 'reviewer');
        $max = config('nashtatrack.overtime.max_weekly');
        $used = Overtime::weekWorkdayHours($overtime->user_id, $overtime->work_date, $overtime->id);

        return view('pm.overtimes.show', [
            'overtime' => $overtime,
            'weekUsed' => $used,
            'weekAfter' => $used + ($overtime->isHoliday() ? 0 : $overtime->planned_hours),
            'maxWeekly' => $max,
            'blocked' => ! $overtime->isHoliday() && $used + $overtime->planned_hours > $max,
            'attendance' => $overtime->user->attendances()->whereDate('date', $overtime->work_date)->first(),
        ]);
    }

    public function approve(Request $request, Overtime $overtime): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        $overtime = $this->service->approve($overtime, $request->user(), $data['review_note'] ?? null);

        $message = "{$overtime->number} disetujui.";
        if ($overtime->status === Overtime::DONE) {
            $message .= ' Realisasi dari absensi: '.jam($overtime->actual_hours).'.';
        }

        return redirect()->route($request->input('from') === 'dashboard' ? 'dashboard' : 'pm.overtimes.index')
            ->with('success', $message);
    }

    public function reject(Request $request, Overtime $overtime): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:500']],
            ['review_note.required' => 'Alasan penolakan wajib diisi.']);

        $this->service->reject($overtime, $request->user(), $data['review_note']);

        return redirect()->route('pm.overtimes.index')->with('success', "{$overtime->number} ditolak.");
    }
}
