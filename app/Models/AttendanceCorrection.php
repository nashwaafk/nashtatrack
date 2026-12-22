<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Eloquent untuk pengajuan koreksi absensi (perubahan jam masuk/pulang & review).
 *
 * Kolom yang dapat diisi ($fillable):
 * - Identitas & waktu : user_id, date, before_in, before_out, after_in, after_out
 * - Bukti & status    : reason, evidence_path, status, note, reviewed_by
 *
 * Relasi method:
 * -   user()     → BelongsTo : relasi ke model User (pengaju koreksi)
 * -   reviewer() → BelongsTo : relasi ke model User via reviewed_by (peninjau/approver)
 *
 * @property \Illuminate\Support\Carbon $date
 */
class AttendanceCorrection extends Model
{
    protected $fillable = [
        'user_id', 'date', 'before_in', 'before_out', 'after_in', 'after_out',
        'reason', 'evidence_path', 'status', 'note', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}