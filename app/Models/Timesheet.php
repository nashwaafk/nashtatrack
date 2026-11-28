<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * TRANSAKSI INTI (fitur wajib 04)
 * Status: Draft → Diajukan → Disetujui | Ditolak (diperbaiki lalu diajukan ulang)
 */
class Timesheet extends Model
{
    public const DRAFT = 'Draft';
    public const SUBMITTED = 'Diajukan';
    public const APPROVED = 'Disetujui';
    public const REJECTED = 'Ditolak';

    public const STATUSES = [self::DRAFT, self::SUBMITTED, self::APPROVED, self::REJECTED];

    protected $fillable = [
        'number', 'user_id', 'work_date', 'note', 'status',
        'review_note', 'reviewed_by', 'submitted_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Nomor dokumen otomatis TS-0001 setelah data dibuat */
    protected static function booted(): void
    {
        static::created(function (Timesheet $timesheet) {
            if (! $timesheet->number) {
                $timesheet->updateQuietly(['number' => 'TS-'.str_pad((string) $timesheet->id, 4, '0', STR_PAD_LEFT)]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TimesheetLine::class);
    }

    /** TOTAL otomatis = Σ jam baris detail */
    public function totalHours(): float
    {
        $lines = $this->relationLoaded('lines') ? $this->lines : $this->lines()->get();

        return (float) $lines->sum('hours');
    }

    /** Engineer hanya boleh mengubah timesheet Draft atau Ditolak */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::REJECTED], true);
    }

    /**
     * Dampak ke anggaran jam per proyek jika timesheet ini disetujui:
     * [project, hours, left, after]
     */
    public function projectImpact(): Collection
    {
        $this->loadMissing('lines.task.project');

        return $this->lines->groupBy(fn ($line) => $line->task->project_id)
            ->map(function ($lines) {
                $project = $lines->first()->task->project;
                $hours = (float) $lines->sum('hours');
                $left = $project->budgetInfo()['left'];

                return ['project' => $project, 'hours' => $hours, 'left' => $left, 'after' => $left - $hours];
            })->values();
    }

    public function projectNames(): string
    {
        $this->loadMissing('lines.task.project');

        return $this->lines->map(fn ($l) => $l->task->project->name)->unique()->implode(', ');
    }
}
