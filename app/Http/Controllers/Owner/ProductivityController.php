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
    public const PERIODS = [
        'week' => 'Minggu ini',
        'month' => 'Bulan ini',
        'last_month' => 'Bulan lalu',
        'quarter' => '3 bulan terakhir',
    ];

    public function index(Request $request): View
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'month';
        $department = $request->query('department', 'Semua');
        $sort = $request->query('sort', 'tcr');
        [$from, $to] = $this->range($period);

        $rows = User::engineers()
            ->when($department !== 'Semua', fn ($q) => $q->where('department', $department))
            ->get()
            ->map(fn (User $u) => ['user' => $u] + $this->metrics($u, $from, $to));

        $rows = match ($sort) {
            'overtime' => $rows->sortByDesc('overtime'),
            'late' => $rows->sortByDesc('late'),
            'name' => $rows->sortBy(fn ($r) => $r['user']->name),
            default => $rows->sortByDesc('tcr'),
        };

        return view('owner.productivity.index', [
            'rows' => $rows, 'period' => $period, 'department' => $department, 'sort' => $sort,
            'periods' => self::PERIODS, 'departments' => User::DEPARTMENTS, 'from' => $from, 'to' => $to,
        ]);
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($user->role === 'engineer', 404);
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'month';
        [$from, $to] = $this->range($period);

        return view('owner.productivity.show', [
            'user' => $user,
            'metrics' => $this->metrics($user, $from, $to),
            'tasks' => $user->tasks()->with('project')->orderBy('due_date')->get(),
            'timesheets' => $user->timesheets()->with('lines.task')->where('status', Timesheet::APPROVED)
                ->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)->orderByDesc('work_date')->get(),
            'overtimes' => $user->overtimes()->with('project')
                ->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)->orderByDesc('work_date')->get(),
            'periodLabel' => self::PERIODS[$period],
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

    private function range(string $period): array
    {
        $t = today();

        return match ($period) {
            'week' => [$t->copy()->startOfWeek(), $t->copy()],
            'last_month' => [$t->copy()->subMonthNoOverflow()->startOfMonth(), $t->copy()->subMonthNoOverflow()->endOfMonth()],
            'quarter' => [$t->copy()->subMonths(3), $t->copy()],
            default => [$t->copy()->startOfMonth(), $t->copy()],
        };
    }
}
