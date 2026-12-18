<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Produktivitas Engineer berbasis data tugas, laporan harian & lembur */
class ProductivityController extends Controller
{
    /** Jumlah bulan yang bisa dipilih di filter (bulan ini + 11 bulan sebelumnya) */
    private const MONTHS = 12;

    public function index(Request $request): View
    {
        $period = $this->period($request);
        [$from, $to] = $this->range($period);

        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $engineers */
        $engineers = User::engineers()->orderBy('name')->get();
        $rows = $engineers->map(fn (User $u) => ['user' => $u] + $this->metrics($u, $from, $to));
        return view('owner.productivity.index', [
            'rows' => $rows, 'period' => $period, 'periods' => $this->periods(), 'from' => $from, 'to' => $to,
        ]);
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($user->role === 'engineer', 404);
        $period = $this->period($request);
        [$from, $to] = $this->range($period);

        return view('owner.productivity.show', [
            'user' => $user,
            'metrics' => $this->metrics($user, $from, $to),
            'tasks' => $user->tasks()->with('project')->orderBy('due_date')->get(),
            'timesheets' => $user->timesheets()->with('lines.task')->where('status', Timesheet::APPROVED)
                ->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)->orderByDesc('work_date')->get(),
            'overtimes' => $user->overtimes()->with('project')
                ->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)->orderByDesc('work_date')->get(),
            'periodLabel' => bulan($period),
            'period' => $period,
        ]);
    }

    /* ---------------- PERHITUNGAN OTOMATIS ---------------- */

    private function metrics(User $user, Carbon $from, Carbon $to): array
    {
        $tasks = $user->tasks()->get();
        $verified = $tasks->where('status', Task::VERIFIED)->count();
        $overtime = $user->overtimes()->where('status', Overtime::DONE)
            ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $to->toDateString())->get();

        return [
            'tasks' => $tasks->count(),
            'verified' => $verified,
            'tcr' => $tasks->count() ? (int) round($verified / $tasks->count() * 100) : 0,   // Task Completion Rate
            'late' => $tasks->filter->isOverdue()->count(),
            'reports' => $user->timesheets()->where('status', Timesheet::APPROVED)                  // laporan harian disetujui
                ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $to->toDateString())->count(),
            'overtime' => (float) $overtime->sum('actual_hours'),                                 // jam lembur realisasi
            'overtimePay' => (int) $overtime->sum('pay_amount'),
        ];
    }

    /** Daftar 12 bulan terakhir: ['2026-12' => 'Desember 2026', ...] */
    private function periods(): array
    {
        $first = today()->startOfMonth();

        return collect(range(0, self::MONTHS - 1))
            ->mapWithKeys(function (int $i) use ($first) {
                $key = $first->copy()->subMonthsNoOverflow($i)->format('Y-m');

                return [$key => bulan($key)];
            })->all();
    }

    /** Bulan dari URL (?period=2026-12); selain 12 bulan di daftar → bulan ini */
    private function period(Request $request): string
    {
        $period = (string) $request->query('period');

        return array_key_exists($period, $this->periods()) ? $period : today()->format('Y-m');
    }

    /** Awal–akhir bulan; bulan berjalan dihitung sampai hari ini */
    private function range(string $period): array
    {
        $from = Carbon::parse($period.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth()->min(today());

        return [$from, $to];
    }
}