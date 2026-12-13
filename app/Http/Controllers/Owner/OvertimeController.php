<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use App\Models\User;
use App\Services\OvertimeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pemantauan biaya & beban lembur untuk Owner / Management */
class OvertimeController extends Controller
{
    public function __construct(private OvertimeService $service)
    {
    }

    public function index(Request $request): View
    {
        $this->service->syncPast();

        $month = (string) $request->query('month');
        $month = preg_match('/^\d{4}-\d{2}$/', $month) ? $month : today()->format('Y-m');
        $start = \Illuminate\Support\Carbon::parse($month.'-01');

        // Tren 6 bulan terakhir (sampai bulan terpilih)
        $trend = collect(range(5, 0))->map(function ($back) use ($start) {
            $m = $start->copy()->subMonthsNoOverflow($back)->format('Y-m');
            $done = Overtime::inMonth($m)->where('status', Overtime::DONE)->get();

            return ['month' => $m, 'hours' => (float) $done->sum('actual_hours'), 'pay' => (int) $done->sum('pay_amount')];
        });

        $done = Overtime::with('user', 'project')->inMonth($month)->where('status', Overtime::DONE)->get();
        $previous = $trend->slice(-2, 1)->first();
        $current = $trend->last();

        $max = config('nashtatrack.overtime.max_weekly');

        return view('owner.overtimes.index', [
            'month' => $month,
            'trend' => $trend,
            'current' => $current,
            'changePct' => $previous['pay'] > 0 ? (int) round(($current['pay'] - $previous['pay']) / $previous['pay'] * 100) : null,
            'byProject' => $done->groupBy(fn ($o) => $o->project?->name ?? 'Tanpa proyek (internal)')
                ->map(fn ($l, $name) => ['name' => $name, 'hours' => $l->sum('actual_hours'), 'pay' => $l->sum('pay_amount')])
                ->sortByDesc('pay')->values(),
            'byPerson' => $done->groupBy('user_id')
                ->map(fn ($l) => ['user' => $l->first()->user, 'hours' => $l->sum('actual_hours'), 'pay' => $l->sum('pay_amount'),
                    'holiday' => $l->where('day_type', 'Hari libur')->count()])
                ->sortByDesc('hours')->values(),
            'weekLoad' => User::engineers()->orderBy('name')->get()
                ->map(fn (User $u) => ['user' => $u, 'hours' => $u->weekOvertimeHours()])
                ->sortByDesc('hours')->values(),
            'maxWeekly' => $max,
            'warnAt' => $max * config('nashtatrack.overtime.warning_pct') / 100,
            'pending' => Overtime::whereIn('status', [Overtime::SUBMITTED, Overtime::APPROVED])->count(),
        ]);
    }
}
