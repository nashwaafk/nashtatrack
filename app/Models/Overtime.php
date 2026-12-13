<?php

namespace App\Models;

use App\Support\OvertimePay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * TRANSAKSI INTI (fitur wajib 04): pengajuan lembur.
 * Diajukan → Disetujui → Selesai (realisasi otomatis dari absensi)
 *          ↘ Ditolak            ↘ Tidak terlaksana (tidak hadir di jam lembur)
 * Diajukan/Disetujui → Dibatalkan (oleh Engineer, sebelum terealisasi)
 */
class Overtime extends Model
{
    public const SUBMITTED = 'Diajukan';
    public const APPROVED = 'Disetujui';
    public const REJECTED = 'Ditolak';
    public const CANCELLED = 'Dibatalkan';
    public const DONE = 'Selesai';
    public const MISSED = 'Tidak terlaksana';

    public const STATUSES = [self::SUBMITTED, self::APPROVED, self::REJECTED, self::CANCELLED, self::DONE, self::MISSED];

    /** Status yang dihitung ke batas 18 jam/minggu */
    public const COUNTED = [self::SUBMITTED, self::APPROVED, self::DONE];

    protected $fillable = [
        'number', 'user_id', 'project_id', 'work_date', 'start_time', 'end_time', 'planned_hours',
        'day_type', 'reason', 'status', 'review_note', 'reviewed_by', 'reviewed_at',
        'actual_hours', 'hourly_rate', 'pay_amount', 'realized_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'planned_hours' => 'float',
            'actual_hours' => 'float',
            'hourly_rate' => 'integer',
            'pay_amount' => 'integer',
            'reviewed_at' => 'datetime',
            'realized_at' => 'datetime',
        ];
    }

    /** Nomor dokumen otomatis LBR-0001 */
    protected static function booted(): void
    {
        static::created(function (Overtime $overtime) {
            if (! $overtime->number) {
                $overtime->updateQuietly(['number' => 'LBR-'.str_pad((string) $overtime->id, 4, '0', STR_PAD_LEFT)]);
            }
        });
    }

    /* ---------- Relasi ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /* ---------- Scope ---------- */

    /** Lembur pada bulan tertentu, format "2026-12" */
    public function scopeInMonth(Builder $query, string $month): Builder
    {
        $start = Carbon::parse($month.'-01');

        return $query->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $start->copy()->endOfMonth()->toDateString());
    }

    /* =====================================================================
     | PERHITUNGAN OTOMATIS
     * ===================================================================== */

    /** Durasi dari jam mulai & selesai, dalam jam desimal (17:00–19:30 → 2,5) */
    public static function duration(?string $start, ?string $end): float
    {
        if (! $start || ! $end) {
            return 0;
        }
        $minutes = self::minutes($end) - self::minutes($start);

        return $minutes > 0 ? round($minutes / 60, 2) : 0;
    }

    /** "17:30" atau "17:30:00" → 1050 menit */
    public static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    /** Sabtu/Minggu = hari istirahat mingguan (sistem 5 hari kerja) */
    public static function dayTypeFor(Carbon|string $date, bool $publicHoliday = false): string
    {
        return $publicHoliday || Carbon::parse($date)->isWeekend() ? OvertimePay::HOLIDAY : OvertimePay::WORKDAY;
    }

    /** Jam yang dihitung: realisasi jika sudah selesai, selain itu rencana */
    public function countedHours(): float
    {
        return $this->status === self::DONE ? (float) $this->actual_hours : (float) $this->planned_hours;
    }

    /** Jam dasar perhitungan upah: realisasi, atau rencana untuk estimasi */
    public function payHours(): float
    {
        return $this->actual_hours !== null ? (float) $this->actual_hours : (float) $this->planned_hours;
    }

    public function breakdown(): array
    {
        return OvertimePay::breakdown($this->payHours(), $this->day_type);
    }

    public function multiplier(): float
    {
        return OvertimePay::multiplier($this->payHours(), $this->day_type);
    }

    /** Upah final (Selesai) atau estimasi (belum selesai) berdasarkan gaji saat ini */
    public function payOrEstimate(): ?int
    {
        if ($this->status === self::DONE) {
            return $this->pay_amount;
        }
        if (in_array($this->status, [self::REJECTED, self::CANCELLED, self::MISSED], true)) {
            return 0;
        }

        return OvertimePay::pay(OvertimePay::hourlyRate($this->user?->salary), $this->payHours(), $this->day_type);
    }

    public function isHoliday(): bool
    {
        return $this->day_type === OvertimePay::HOLIDAY;
    }

    /** Engineer boleh mengubah selama masih Diajukan */
    public function isEditable(): bool
    {
        return $this->status === self::SUBMITTED;
    }

    /** Engineer boleh membatalkan sebelum terealisasi */
    public function isCancellable(): bool
    {
        return in_array($this->status, [self::SUBMITTED, self::APPROVED], true);
    }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5).'–'.substr($this->end_time, 0, 5);
    }

    /**
     * Total jam lembur HARI KERJA seorang karyawan pada minggu (Senin–Minggu) tanggal tertentu.
     * Dipakai untuk batas 18 jam/minggu (PP 35/2021 Pasal 26).
     */
    public static function weekWorkdayHours(int $userId, Carbon|string $date, ?int $exceptId = null): float
    {
        $date = Carbon::parse($date);

        return (float) static::query()
            ->where('user_id', $userId)
            ->where('day_type', OvertimePay::WORKDAY)
            ->whereIn('status', self::COUNTED)
            ->whereDate('work_date', '>=', $date->copy()->startOfWeek()->toDateString())
            ->whereDate('work_date', '<=', $date->copy()->endOfWeek()->toDateString())
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->get()
            ->sum(fn (Overtime $o) => $o->countedHours());
    }
}
