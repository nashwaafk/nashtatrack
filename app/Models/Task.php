<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Eloquent untuk Tugas proyek (alur status, progres, kendala, dan sinkronisasi status proyek).
 *
 * Konstanta status:
 * - ASSIGNED    : 'Ditugaskan'
 * - IN_PROGRESS : 'Dalam Proses'
 * - WAITING     : 'Menunggu Verifikasi'
 * - REVISION    : 'Revisi'
 * - VERIFIED    : 'Terverifikasi'
 * - STATUSES    : daftar lengkap kelima status tugas di atas
 *
 * Kolom yang dapat diisi ($fillable):
 * - Relasi & deskripsi : project_id, assignee_id, name, description, due_date, last_activity_at
 * - Progres & review   : progress, status, issue, urgency, evidence_path, review_note
 *
 * Lifecycle hook, relasi & helper method:
 * -   booted()    → static    : memanggil syncStatusFromTasks() pada proyek saat tugas disimpan/dihapus
 * -   project()   → BelongsTo : relasi ke model Project induk
 * -   assignee()  → BelongsTo : relasi ke model User via assignee_id (penanggung jawab tugas)
 * -   isOverdue() → bool      : cek apakah tugas belum Terverifikasi dan sudah melewati due_date
 *
 * @property \Illuminate\Support\Carbon $due_date
 * @property \Illuminate\Support\Carbon|null $last_activity_at
 */
class Task extends Model
{
    public const ASSIGNED = 'Ditugaskan';
    public const IN_PROGRESS = 'Dalam Proses';
    public const WAITING = 'Menunggu Verifikasi';
    public const REVISION = 'Revisi';
    public const VERIFIED = 'Terverifikasi';

    public const STATUSES = [self::ASSIGNED, self::IN_PROGRESS, self::WAITING, self::REVISION, self::VERIFIED];

    protected $fillable = [
        'project_id', 'assignee_id', 'name', 'description', 'due_date',
        'progress', 'status', 'issue', 'urgency', 'evidence_path', 'review_note', 'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'last_activity_at' => 'date',
            'progress' => 'integer',
        ];
    }

    /**
     * Status proyek otomatis mengikuti tugasnya:
     * Belum mulai → Berjalan (ada tugas dikerjakan) → Selesai (semua tugas terverifikasi).
     */
    protected static function booted(): void
    {
        static::saved(fn (Task $task) => $task->project?->syncStatusFromTasks());
        static::deleted(fn (Task $task) => $task->project?->syncStatusFromTasks());
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::VERIFIED && $this->due_date->lt(today());
    }
}