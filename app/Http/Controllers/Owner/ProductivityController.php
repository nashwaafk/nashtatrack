<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Controller halaman Produktivitas Karyawan (khusus peran Owner).
 *
 * Menghitung indikator produktivitas setiap Engineer per bulan dari dua sumber data:
 * 1. Data tugas      → jumlah tugas, tugas terverifikasi, TCR, tugas lewat tenggat
 * 2. Data kehadiran  → jumlah hari hadir, hadir tepat waktu, persentase kehadiran
 *
 * Route : GET /owner/productivity        → index() : daftar semua engineer + grafik Top 5
 *         GET /owner/productivity/{user} → show()  : detail satu engineer
 */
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

        // Top 5 karyawan paling rajin: % kehadiran tertinggi (seri → tepat waktu terbanyak → nama)
        $top = $rows->sortBy([['attendancePct', 'desc'], ['onTime', 'desc'], [fn ($a, $b) => strcmp($a['user']->name, $b['user']->name)]])
            ->take(5)->values();

        return view('owner.productivity.index', [
            'rows' => $rows, 'top' => $top, 'workDays' => $this->workDays($from, $to),
            'period' => $period, 'periods' => $this->periods(), 'from' => $from, 'to' => $to,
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
            'attendances' => $user->attendances()
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->orderByDesc('date')->get(),
            'periodLabel' => $this->monthLabel($period),
            'period' => $period,
        ]);
    }

    /* ---------------- PERHITUNGAN OTOMATIS ---------------- */

    private function metrics(User $user, Carbon $from, Carbon $to): array
    {
        $tasks = $user->tasks()->get();
        $verified = $tasks->where('status', Task::VERIFIED)->count();
        $present = $user->attendances()->whereNotNull('check_in')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();

        return [
            'tasks' => $tasks->count(),
            'verified' => $verified,
            'tcr' => $tasks->count() ? (int) round($verified / $tasks->count() * 100) : 0,   // Task Completion Rate
            'late' => $tasks->filter->isOverdue()->count(),
            'present' => $present->count(),                                                        // hari hadir (check-in)
            'onTime' => $present->filter(fn ($a) => substr($a->check_in, 0, 5) <= config('nashtatrack.work_start'))->count(),
            'attendancePct' => ($days = $this->workDays($from, $to))
                ? min(100, (int) round($present->count() / $days * 100)) : 0,               // hadir ÷ hari kerja
        ];
    }

    /** Jumlah hari kerja (Senin–Jumat) dalam periode */
    private function workDays(Carbon $from, Carbon $to): int
    {
        return $from->lte($to) ? (int) $from->diffInWeekdays($to->copy()->addDay()) : 0;
    }

    /** Daftar 12 bulan terakhir: ['2026-12' => 'Desember 2026', ...] */
    private function periods(): array
    {
        $first = today()->startOfMonth();

        return collect(range(0, self::MONTHS - 1))
            ->mapWithKeys(function (int $i) use ($first) {
                $key = $first->copy()->subMonthsNoOverflow($i)->format('Y-m');

                return [$key => $this->monthLabel($key)];
            })->all();
    }

    /** Nama bulan Bahasa Indonesia, contoh: "Desember 2026" */
    private function monthLabel(string $period): string
    {
        return Carbon::parse($period.'-01')->locale('id')->translatedFormat('F Y');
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