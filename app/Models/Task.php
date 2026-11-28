<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const ASSIGNED = 'Ditugaskan';
    public const IN_PROGRESS = 'Dalam Proses';
    public const WAITING = 'Menunggu Verifikasi';
    public const REVISION = 'Revisi';
    public const VERIFIED = 'Terverifikasi';

    public const STATUSES = [self::ASSIGNED, self::IN_PROGRESS, self::WAITING, self::REVISION, self::VERIFIED];

    protected $fillable = [
        'project_id', 'assignee_id', 'name', 'description', 'due_date', 'est_hours',
        'progress', 'status', 'issue', 'urgency', 'evidence_path', 'review_note', 'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'last_activity_at' => 'date',
            'est_hours' => 'float',
            'progress' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TimesheetLine::class);
    }

    /** Jam aktual = Σ jam timesheet DISETUJUI untuk tugas ini */
    public function actualHours(): float
    {
        return (float) $this->lines()
            ->whereHas('timesheet', fn ($q) => $q->where('status', Timesheet::APPROVED))
            ->sum('hours');
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::VERIFIED && $this->due_date->lt(today());
    }
}
