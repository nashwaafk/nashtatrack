<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Requests\OvertimeRequest;
use App\Models\Overtime;
use App\Models\Project;
use App\Services\OvertimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * TRANSAKSI INTI (fitur wajib 04) — sisi Engineer: mengajukan lembur.
 */
class OvertimeController extends Controller
{
    public function __construct(private OvertimeService $service)
    {
    }

    public function index(Request $request): View
    {
        $this->service->syncPast();

        $user = $request->user();
        $month = $this->month($request);
        $status = $request->query('status', 'Semua');

        $monthItems = $user->overtimes()->with('user')->inMonth($month)->get();
        $done = $monthItems->where('status', Overtime::DONE);

        return view('engineer.overtimes.index', [
            'overtimes' => $user->overtimes()->with('project', 'user')->inMonth($month)
                ->when($status !== 'Semua', fn ($q) => $q->where('status', $status))
                ->orderByDesc('work_date')->get(),
            'month' => $month,
            'status' => $status,
            'weekHours' => $user->weekOvertimeHours(),
            'maxWeekly' => config('nashtatrack.overtime.max_weekly'),
            'monthHours' => $done->sum('actual_hours'),
            'monthPay' => $done->sum('pay_amount'),
            'pendingPay' => $monthItems->whereIn('status', [Overtime::SUBMITTED, Overtime::APPROVED])->sum(fn ($o) => $o->payOrEstimate()),
            'hasSalary' => (bool) $user->salary,
        ]);
    }

    public function create(Request $request): View
    {
        return view('engineer.overtimes.form', $this->formData($request, new Overtime([
            'work_date' => today(), 'start_time' => config('nashtatrack.work_end'), 'end_time' => '19:00',
        ])));
    }

    public function store(OvertimeRequest $request): RedirectResponse
    {
        $overtime = $request->user()->overtimes()->create($this->data($request) + ['status' => Overtime::SUBMITTED]);
        $overtime->refresh();

        return redirect()->route('engineer.overtimes.show', $overtime)
            ->with('success', "{$overtime->number} diajukan ke PM ({$overtime->timeRange()}, ".jam($overtime->planned_hours).').');
    }

    public function show(Request $request, Overtime $overtime): View
    {
        $this->ensureOwner($request, $overtime);
        $overtime->load('project', 'reviewer', 'user');

        return view('engineer.overtimes.show', [
            'overtime' => $overtime,
            'attendance' => $request->user()->attendances()->whereDate('date', $overtime->work_date)->first(),
        ]);
    }

    public function edit(Request $request, Overtime $overtime): View|RedirectResponse
    {
        $this->ensureOwner($request, $overtime);

        if (! $overtime->isEditable()) {
            return back()->with('error', 'Pengajuan yang sudah diproses PM tidak dapat diubah.');
        }

        return view('engineer.overtimes.form', $this->formData($request, $overtime));
    }

    public function update(OvertimeRequest $request, Overtime $overtime): RedirectResponse
    {
        $this->ensureOwner($request, $overtime);
        abort_unless($overtime->isEditable(), 403, 'Pengajuan tidak dapat diubah.');

        $overtime->update($this->data($request));

        return redirect()->route('engineer.overtimes.show', $overtime)->with('success', "{$overtime->number} diperbarui.");
    }

    public function cancel(Request $request, Overtime $overtime): RedirectResponse
    {
        $this->ensureOwner($request, $overtime);

        if (! $overtime->isCancellable()) {
            return back()->with('error', 'Pengajuan ini tidak dapat dibatalkan.');
        }

        $overtime->update(['status' => Overtime::CANCELLED]);

        return redirect()->route('engineer.overtimes.index')->with('success', "{$overtime->number} dibatalkan.");
    }

    /* ---------------- helper ---------------- */

    private function ensureOwner(Request $request, Overtime $overtime): void
    {
        abort_unless($overtime->user_id === $request->user()->id, 404);
    }

    private function data(OvertimeRequest $request): array
    {
        $v = $request->validated();

        return [
            'work_date' => $v['work_date'],
            'start_time' => $v['start_time'],
            'end_time' => $v['end_time'],
            'planned_hours' => Overtime::duration($v['start_time'], $v['end_time']),
            'day_type' => Overtime::dayTypeFor($v['work_date'], $request->boolean('public_holiday')),
            'project_id' => $v['project_id'] ?? null,
            'reason' => trim($v['reason']),
        ];
    }

    private function formData(Request $request, Overtime $overtime): array
    {
        $user = $request->user();
        $projectIds = $user->tasks()->pluck('project_id')->unique();

        return [
            'overtime' => $overtime,
            'projects' => Project::whereIn('id', $projectIds)->where('status', '!=', 'Selesai')->orderBy('name')->get(),
            'hourlyRate' => $user->hourlyRate(),
            // Lembur hari kerja yang sudah tercatat per minggu (untuk kalkulator di form)
            'weekUsage' => $user->overtimes()->where('day_type', 'Hari kerja')->whereIn('status', Overtime::COUNTED)
                ->when($overtime->exists, fn ($q) => $q->whereKeyNot($overtime->id))
                ->get()->groupBy(fn ($o) => $o->work_date->copy()->startOfWeek()->toDateString())
                ->map(fn ($items) => $items->sum(fn ($o) => $o->countedHours())),
            'cfg' => config('nashtatrack.overtime') + ['work_end' => config('nashtatrack.work_end')],
        ];
    }

    private function month(Request $request): string
    {
        $month = (string) $request->query('month');

        return preg_match('/^\d{4}-\d{2}$/', $month) ? $month : today()->format('Y-m');
    }
}
