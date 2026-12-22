<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Eloquent untuk Proyek beserta sinkronisasi status, progres, jadwal, dan kesehatan proyek (fitur wajib 05).
 *
 * Konstanta & label:
 * - STATUSES : ['Direncanakan', 'Berjalan', 'Ditunda', 'Selesai']
 * - LABELS   : pemetaan nilai status DB ke label tampilan (Direncanakan → Belum mulai)
 *
 * Kolom yang dapat diisi ($fillable):
 * - Identitas & relasi : code, name, client_id, pm_id, status, contract_value, notes
 * - Rentang waktu     : start_date, end_date
 *
 * Relasi, sinkronisasi & helper method:
 * -   statusLabel()         → string    : ambil label tampilan status proyek
 * -   syncStatusFromTasks() → void      : sinkronkan status otomatis dari tugas (kecuali Ditunda)
 * -   client()              → BelongsTo : relasi ke model Client
 * -   pm()                  → BelongsTo : relasi ke model User via pm_id (Project Manager)
 * -   tasks()               → HasMany   : relasi ke model Task
 * -   progress()            → int       : rata-rata progres seluruh tugas proyek
 * -   averageProgress()     → static    : hitung rata-rata progres dari koleksi tugas
 * -   elapsedPct()          → int       : persentase waktu berjalan (0–100)
 * -   healthInfo()          → array     : evaluasi kesehatan proyek (Selesai, Belum mulai, Kritis, Perlu perhatian, Sehat)
 * -   scheduleInfo()        → array     : informasi keterlambatan (late), sisa hari (left), dan status jadwal (state)
 * -   nextCode()            → static    : generate kode proyek otomatis berikutnya (PRJ-001, PRJ-002, ...)
 *
 * @property \Illuminate\Support\Carbon $start_date
 * @property \Illuminate\Support\Carbon $end_date
 */
class Project extends Model
{
    public const STATUSES = ['Direncanakan', 'Berjalan', 'Ditunda', 'Selesai'];

    /** Nama status yang tampil di layar (nilai di database tetap) */
    public const LABELS = ['Direncanakan' => 'Belum mulai', 'Berjalan' => 'Berjalan', 'Ditunda' => 'Ditunda', 'Selesai' => 'Selesai'];

    protected $fillable = [
        'code', 'name', 'client_id', 'pm_id', 'start_date', 'end_date',
        'status', 'contract_value', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'contract_value' => 'integer',
        ];
    }

    /* ---------- Relasi ---------- */

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    /**
     * Status proyek mengikuti tugasnya (dipanggil otomatis setiap tugas disimpan/dihapus):
     * - semua tugas Terverifikasi            → Selesai
     * - ada tugas yang sudah mulai dikerjakan → Berjalan
     * - belum ada tugas / semua masih Ditugaskan → Belum mulai (Direncanakan)
     * Proyek berstatus Ditunda tidak diubah otomatis.
     */
    public function syncStatusFromTasks(): void
    {
        if ($this->status === 'Ditunda') {
            return;
        }

        $statuses = $this->tasks()->pluck('status');
        $new = match (true) {
            $statuses->isNotEmpty() && $statuses->every(fn ($s) => $s === Task::VERIFIED) => 'Selesai',
            $statuses->contains(fn ($s) => $s !== Task::ASSIGNED) => 'Berjalan',
            default => 'Direncanakan',
        };

        if ($new !== $this->status) {
            $this->update(['status' => $new]);
        }
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function pm(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pm_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /* =====================================================================
     | PERHITUNGAN OTOMATIS (fitur wajib 05)
     ===================================================================== */

    /** Progres proyek = rata-rata progres semua tugasnya */
    public function progress(): int
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();

        return self::averageProgress($tasks);
    }

    public static function averageProgress($tasks): int
    {
        return (int) round($tasks->avg('progress') ?? 0);
    }

    /** Persentase waktu proyek yang sudah berjalan (0–100) */
    public function elapsedPct(): int
    {
        $total = max(1, $this->start_date->diffInDays($this->end_date));
        $passed = $this->start_date->diffInDays(today(), false);

        return (int) max(0, min(100, round($passed / $total * 100)));
    }

    /**
     * KESEHATAN PROYEK — dicek berurutan, berhenti di aturan pertama yang cocok:
     * ① Belum mulai     : status Direncanakan / waktu berjalan kurang dari 10%
     * ② Kritis          : lewat tenggat & belum selesai, atau progres tertinggal lebih dari 15 poin dari waktu
     * ③ Perlu perhatian : tertinggal 1–15 poin, ada tugas lewat tenggat, atau kendala urgensi Tinggi
     * ④ Sehat
     */
    public function healthInfo(): array
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();
        $progress = self::averageProgress($tasks);
        $elapsed = $this->elapsedPct();
        $gap = $progress - $elapsed;                      // + di depan jadwal, - tertinggal
        $late = $this->scheduleInfo()['late'];
        $overdue = $tasks->filter->isOverdue()->count();
        $highIssues = $tasks->where('status', '!=', Task::VERIFIED)->where('urgency', 'Tinggi')->whereNotNull('issue')->count();

        [$status, $reason] = match (true) {
            $this->status === 'Selesai' => ['Selesai', 'Proyek sudah selesai'],
            $this->status === 'Direncanakan' => ['Belum mulai', 'Status berubah otomatis menjadi Berjalan saat Engineer mulai mengerjakan tugas'],
            $elapsed < 10 && $late === 0 => ['Sehat', "Proyek baru dimulai, progres {$progress}%"],
            $late > 0 && $progress < 100 => ['Kritis', "Lewat tenggat {$late} hari, progres baru {$progress}%"],
            $gap < -15 => ['Kritis', 'Progres tertinggal '.abs($gap).' poin dari waktu berjalan'],
            $gap < 0 => ['Perlu perhatian', 'Progres tertinggal '.abs($gap).' poin dari waktu berjalan'],
            $overdue > 0 => ['Perlu perhatian', "Ada {$overdue} tugas lewat tenggat"],
            $highIssues > 0 => ['Perlu perhatian', "Ada {$highIssues} kendala berurgensi tinggi"],
            default => ['Sehat', $gap > 0 ? "Progres {$gap} poin di depan jadwal" : 'Progres sesuai jadwal'],
        };

        return compact('status', 'reason', 'progress', 'elapsed', 'gap', 'late', 'overdue', 'highIssues');
    }

    /** Hari terlambat & sisa hari menuju tenggat */
    public function scheduleInfo(): array
    {
        if ($this->status === 'Selesai') {
            return ['late' => 0, 'left' => 0, 'state' => 'Selesai'];
        }

        $diff = (int) $this->end_date->copy()->startOfDay()->diffInDays(today(), false);
        $late = max(0, $diff);
        $left = max(0, -$diff);

        $state = match (true) {
            $late > 0 => "Terlambat {$late} hari",
            $left <= 14 => 'Mendekati tenggat',
            default => 'Tepat waktu',
        };

        return ['late' => $late, 'left' => $left, 'state' => $state];
    }

    public static function nextCode(): string
    {
        $last = (int) static::query()->max('id');

        return 'PRJ-'.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }
}