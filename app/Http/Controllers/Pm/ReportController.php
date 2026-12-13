<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use App\Models\Project;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\TimesheetLine;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Laporan + export CSV/PDF (fitur wajib 06) */
class ReportController extends Controller
{
    public const TYPES = [
        'task' => 'Rekap Progres Tugas',
        'timesheet' => 'Rekap Laporan Harian Disetujui',
        'overtime' => 'Rekap Lembur Tim',
        'project' => 'Kesehatan & Jadwal Proyek',
    ];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        [$header, $rows] = $this->build($filters);

        return view('pm.reports.index', [
            'filters' => $filters,
            'types' => self::TYPES,
            'projects' => Project::orderBy('name')->get(),
            'header' => $header,
            'rows' => $rows,
        ]);
    }

    public function export(Request $request): Response
    {
        $filters = $this->filters($request);
        $request->validate(['format' => ['required', 'in:csv,pdf']]);

        [$header, $rows] = $this->build($filters);
        $title = self::TYPES[$filters['type']];
        $filename = 'NashTaTrack_'.str_replace([' ', '&'], ['_', 'dan'], $title).'_'.now()->format('Ymd');

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($header, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");               // BOM agar Excel membaca UTF-8
                fputcsv($out, $header);
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, "{$filename}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $data = compact('header', 'rows', 'title', 'filters');

        // PDF memakai barryvdh/laravel-dompdf. Jika paket belum terpasang, tampilkan versi cetak browser.
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pm.reports.pdf', $data)
                ->setPaper('a4', 'landscape')
                ->download("{$filename}.pdf");
        }

        return response()->view('pm.reports.pdf', $data + ['printMode' => true]);
    }

    /* ---------------- helper ---------------- */

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', array_keys(self::TYPES))],
            'project_id' => ['nullable', 'exists:projects,id'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ]);

        return [
            'type' => $data['type'] ?? 'task',
            'project_id' => $data['project_id'] ?? null,
            'start' => $data['start'] ?? today()->startOfMonth()->toDateString(),
            'end' => $data['end'] ?? today()->toDateString(),
        ];
    }

    /** @return array{0: array, 1: array} header + baris laporan */
    private function build(array $f): array
    {
        return match ($f['type']) {
            'timesheet' => $this->timesheetReport($f),
            'overtime' => $this->overtimeReport($f),
            'project' => $this->projectReport($f),
            default => $this->taskReport($f),
        };
    }

    private function taskReport(array $f): array
    {
        $tasks = Task::with('project', 'assignee')
            ->when($f['project_id'], fn ($q) => $q->where('project_id', $f['project_id']))
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->whereDate('last_activity_at', '>=', $f['start'])->whereDate('last_activity_at', '<=', $f['end']))
                ->orWhere(fn ($w) => $w->whereDate('due_date', '>=', $f['start'])->whereDate('due_date', '<=', $f['end'])))
            ->orderBy('project_id')->orderBy('due_date')->get();

        $header = ['Proyek', 'Tugas', 'Engineer', 'Tenggat', 'Progres (%)', 'Status', 'Kendala', 'Urgensi'];
        $rows = $tasks->map(fn ($t) => [
            $t->project->name, $t->name, $t->assignee->name, $t->due_date->toDateString(),
            $t->progress, $t->status, $t->issue, $t->urgency,
        ])->all();

        return [$header, $rows];
    }

    private function timesheetReport(array $f): array
    {
        $lines = TimesheetLine::with('timesheet.user', 'task.project')
            ->whereHas('timesheet', fn ($q) => $q->where('status', Timesheet::APPROVED)
                ->whereDate('work_date', '>=', $f['start'])->whereDate('work_date', '<=', $f['end']))
            ->when($f['project_id'], fn ($q) => $q->whereHas('task', fn ($t) => $t->where('project_id', $f['project_id'])))
            ->get()->sortBy(fn ($l) => $l->timesheet->work_date);

        $header = ['No. Laporan', 'Tanggal', 'Engineer', 'Proyek', 'Tugas', 'Aktivitas'];
        $rows = $lines->map(fn ($l) => [
            $l->timesheet->number, $l->timesheet->work_date->toDateString(), $l->timesheet->user->name,
            $l->task->project->name, $l->task->name, $l->activity,
        ])->values()->all();

        return [$header, $rows];
    }

    /** Rekap lembur untuk PM: jam saja (upah hanya terlihat oleh Admin/HR & Owner) */
    private function overtimeReport(array $f): array
    {
        $items = Overtime::with('user', 'project')
            ->whereDate('work_date', '>=', $f['start'])->whereDate('work_date', '<=', $f['end'])
            ->when($f['project_id'], fn ($q) => $q->where('project_id', $f['project_id']))
            ->orderBy('work_date')->get();

        $header = ['No. Lembur', 'Tanggal', 'Engineer', 'Proyek', 'Jenis hari', 'Jadwal', 'Jam disetujui', 'Jam realisasi', 'Status', 'Alasan'];
        $rows = $items->map(fn ($o) => [
            $o->number, $o->work_date->toDateString(), $o->user->name, $o->project?->name ?? '-', $o->day_type,
            $o->timeRange(), $o->planned_hours, $o->actual_hours ?? '', $o->status, $o->reason,
        ])->all();

        if ($rows) {
            $rows[] = ['TOTAL', '', '', '', '', '', '', $items->where('status', Overtime::DONE)->sum('actual_hours'), '', ''];
        }

        return [$header, $rows];
    }

    private function projectReport(array $f): array
    {
        $projects = Project::with('client', 'tasks')
            ->when($f['project_id'], fn ($q) => $q->whereKey($f['project_id']))
            ->orderBy('code')->get();

        $header = ['Kode', 'Proyek', 'Klien', 'Progres (%)', 'Waktu berjalan (%)', 'Kesehatan', 'Alasan',
            'Tenggat', 'Status jadwal', 'Estimasi denda (Rp)'];
        $rows = $projects->map(function ($p) {
            $h = $p->healthInfo();
            $s = $p->scheduleInfo();

            return [$p->code, $p->name, $p->client->name, $h['progress'], $h['elapsed'], $h['status'], $h['reason'],
                $p->end_date->toDateString(), $s['state'], $s['penalty']];
        })->all();

        return [$header, $rows];
    }
}
