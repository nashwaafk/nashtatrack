<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persetujuan timesheet = "transaksi penjualan" versi NashTaTrack.
 * Seperti stok barang, anggaran jam proyek dicek dan dikunci di dalam
 * DB transaction supaya tidak terpakai dua kali oleh dua PM bersamaan.
 */
class TimesheetApprovalService
{
    public function approve(Timesheet $timesheet, User $reviewer, ?string $note = null): Timesheet
    {
        return DB::transaction(function () use ($timesheet, $reviewer, $note) {
            /** @var Timesheet $locked */
            $locked = Timesheet::whereKey($timesheet->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Timesheet::SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'Timesheet ini tidak berstatus Diajukan.',
                ]);
            }

            $locked->load('lines.task');

            // 1) Cek "stok" anggaran jam per proyek
            foreach ($locked->lines->groupBy(fn ($l) => $l->task->project_id) as $projectId => $lines) {
                $project = Project::whereKey($projectId)->lockForUpdate()->firstOrFail();
                $left = $project->budgetInfo()['left'];
                $need = (float) $lines->sum('hours');

                if ($need > $left) {
                    throw ValidationException::withMessages([
                        'budget' => "Sisa anggaran jam {$project->name} tidak cukup: sisa ".jam($left).', diajukan '.jam($need).'.',
                    ]);
                }
            }

            // 2) Ubah status transaksi
            $locked->update([
                'status' => Timesheet::APPROVED,
                'review_note' => $note,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            // 3) Efek samping ke tugas: Ditugaskan → Dalam Proses, catat tanggal aktivitas
            foreach ($locked->lines as $line) {
                $task = $line->task;
                if ($task->status === Task::ASSIGNED) {
                    $task->status = Task::IN_PROGRESS;
                }
                if (! $task->last_activity_at || $locked->work_date->gt($task->last_activity_at)) {
                    $task->last_activity_at = $locked->work_date;
                }
                $task->save();
            }

            return $locked;
        });
    }

    public function reject(Timesheet $timesheet, User $reviewer, string $note): Timesheet
    {
        if ($timesheet->status !== Timesheet::SUBMITTED) {
            throw ValidationException::withMessages(['status' => 'Timesheet ini tidak berstatus Diajukan.']);
        }

        $timesheet->update([
            'status' => Timesheet::REJECTED,
            'review_note' => $note,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        return $timesheet;
    }
}
