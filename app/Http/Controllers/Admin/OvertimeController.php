<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use App\Models\User;
use App\Services\OvertimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rekap lembur bulanan untuk penggajian (Admin/HR) + ekspor CSV (fitur wajib 06) */
class OvertimeController extends Controller
{
    public function __construct(private OvertimeService $service)
    {
    }

    public function index(Request $request): View
    {
        $this->service->syncPast();
        $f = $this->filters($request);

        $items = $this->items($f);
        $rows = $this->summary($items, $f);

        return view('admin.overtimes.index', [
            'f' => $f,
            'rows' => $rows,
            'items' => $items->sortByDesc('work_date'),
            'departments' => User::DEPARTMENTS,
            'totalHours' => $rows->sum('actual'),
            'totalPay' => $rows->sum('pay'),
            'nearLimit' => $this->nearLimit(),
            'noSalary' => User::engineers()->whereNull('salary')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $f = $this->filters($request);
        $items = $this->items($f)->sortBy('work_date');
        $filename = 'NashTaTrack_Rekap_Lembur_'.$f['month'].'.csv';

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
            fputcsv($out, ['No. Lembur', 'Tanggal', 'NIK', 'Nama', 'Departemen', 'Proyek', 'Jenis hari', 'Jadwal',
                'Jam disetujui', 'Jam realisasi', 'Upah sejam (Rp)', 'Total pengali', 'Upah lembur (Rp)', 'Status']);
            foreach ($items as $o) {
                fputcsv($out, [
                    $o->number, $o->work_date->toDateString(), $o->user->nik, $o->user->name, $o->user->department,
                    $o->project?->name ?? '-', $o->day_type, $o->timeRange(), $o->planned_hours, $o->actual_hours ?? '',
                    $o->hourly_rate ?? '', $o->status === Overtime::DONE ? $o->multiplier() : '', $o->pay_amount ?? '', $o->status,
                ]);
            }
            fputcsv($out, ['TOTAL', '', '', '', '', '', '', '', '', $items->where('status', Overtime::DONE)->sum('actual_hours'),
                '', '', $items->sum('pay_amount'), '']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ---------------- helper ---------------- */

    private function filters(Request $request): array
    {
        $month = (string) $request->query('month');

        return [
            'month' => preg_match('/^\d{4}-\d{2}$/', $month) ? $month : today()->format('Y-m'),
            'department' => $request->query('department', 'Semua'),
            'q' => trim((string) $request->query('q')),
            'sort' => $request->query('sort', 'pay'),
        ];
    }

    private function items(array $f): Collection
    {
        return Overtime::with('user', 'project')->inMonth($f['month'])
            ->whereHas('user', fn ($u) => $u
                ->when($f['department'] !== 'Semua', fn ($q) => $q->where('department', $f['department']))
                ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$f['q']}%")
                    ->orWhere('nik', 'like', "%{$f['q']}%"))))
            ->get();
    }

    /** Rekap per karyawan */
    private function summary(Collection $items, array $f): Collection
    {
        $rows = $items->groupBy('user_id')->map(function (Collection $list) {
            $done = $list->where('status', Overtime::DONE);

            return [
                'user' => $list->first()->user,
                'count' => $list->count(),
                'approved' => $list->whereIn('status', [Overtime::APPROVED, Overtime::DONE, Overtime::MISSED])->sum('planned_hours'),
                'actual' => (float) $done->sum('actual_hours'),
                'holiday' => (float) $done->where('day_type', 'Hari libur')->sum('actual_hours'),
                'pay' => (int) $done->sum('pay_amount'),
                'missing' => $done->whereNull('pay_amount')->count(),
            ];
        })->values();

        return (match ($f['sort']) {
            'hours' => $rows->sortByDesc('actual'),
            'name' => $rows->sortBy(fn ($r) => $r['user']->name),
            default => $rows->sortByDesc('pay'),
        })->values();
    }

    /** Engineer yang lembur hari kerjanya minggu ini ≥ 80% dari 18 jam */
    private function nearLimit(): Collection
    {
        $max = config('nashtatrack.overtime.max_weekly');
        $limit = $max * config('nashtatrack.overtime.warning_pct') / 100;

        return User::engineers()->get()
            ->map(fn (User $u) => ['user' => $u, 'hours' => $u->weekOvertimeHours()])
            ->filter(fn ($r) => $r['hours'] >= $limit)->values();
    }
}
