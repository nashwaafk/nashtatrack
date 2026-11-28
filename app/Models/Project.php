<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    public const STATUSES = ['Direncanakan', 'Berjalan', 'Ditunda', 'Selesai'];

    protected $fillable = [
        'code', 'name', 'client_id', 'pm_id', 'start_date', 'end_date',
        'status', 'budget_hours', 'contract_value', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget_hours' => 'integer',
            'contract_value' => 'integer',
        ];
    }

    /** cache per-request supaya query jam terpakai tidak diulang */
    protected ?float $usedHoursCache = null;

    /* ---------- Relasi ---------- */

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
     | Analogi toko: anggaran jam = STOK, timesheet disetujui = barang terjual
     * ===================================================================== */

    /** Jam terpakai = Σ jam baris timesheet berstatus Disetujui untuk tugas proyek ini */
    public function usedHours(): float
    {
        return $this->usedHoursCache ??= (float) TimesheetLine::query()
            ->whereHas('task', fn ($q) => $q->where('project_id', $this->id))
            ->whereHas('timesheet', fn ($q) => $q->where('status', Timesheet::APPROVED))
            ->sum('hours');
    }

    /** Sisa anggaran jam ("sisa stok") + status Aman / Menipis / Habis / Melebihi anggaran */
    public function budgetInfo(): array
    {
        $used = $this->usedHours();
        $budget = (float) $this->budget_hours;
        $left = $budget - $used;
        $pct = $budget > 0 ? round($used / $budget * 100) : 0;

        $state = match (true) {
            $left < 0 => 'Melebihi anggaran',
            $left == 0.0 => 'Habis',
            $pct >= config('nashtatrack.budget_warning_pct') => 'Menipis',
            default => 'Aman',
        };

        return compact('budget', 'used', 'left', 'pct', 'state');
    }

    /** Progres berbobot = Σ(progres tugas × estimasi jam) ÷ Σ estimasi jam */
    public function weightedProgress(): int
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();

        return self::weighted($tasks);
    }

    public static function weighted($tasks): int
    {
        $weight = $tasks->sum(fn ($t) => (float) $t->est_hours);
        if ($weight <= 0) {
            return (int) round($tasks->avg('progress') ?? 0);
        }

        return (int) round($tasks->sum(fn ($t) => $t->progress * (float) $t->est_hours) / $weight);
    }

    /** Hari terlambat & estimasi denda = min(hari, 50) × 1‰ × nilai kontrak */
    public function scheduleInfo(): array
    {
        if ($this->status === 'Selesai') {
            return ['late' => 0, 'left' => 0, 'penalty' => 0, 'state' => 'Selesai', 'critical' => false];
        }

        $diff = (int) $this->end_date->copy()->startOfDay()->diffInDays(today(), false);
        $late = max(0, $diff);
        $left = max(0, -$diff);
        $penaltyDays = min($late, config('nashtatrack.penalty_max_days'));
        $penalty = (int) round($penaltyDays * config('nashtatrack.penalty_rate') * $this->contract_value);

        $state = match (true) {
            $late > 0 => "Terlambat {$late} hari",
            $left <= 14 => 'Mendekati tenggat',
            default => 'Tepat waktu',
        };

        return ['late' => $late, 'left' => $left, 'penalty' => $penalty, 'state' => $state, 'critical' => $late >= 40];
    }

    public static function nextCode(): string
    {
        $last = (int) static::query()->max('id');

        return 'PRJ-'.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }
}
