<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Overtime;
use App\Models\User;
use App\Support\OvertimePay;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur lembur: persetujuan PM → realisasi otomatis dari absensi → upah lembur.
 */
class OvertimeService
{
    public function approve(Overtime $overtime, User $reviewer, ?string $note = null): Overtime
    {
        return DB::transaction(function () use ($overtime, $reviewer, $note) {
            $locked = Overtime::whereKey($overtime->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Overtime::SUBMITTED) {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini tidak berstatus Diajukan.']);
            }

            // Cek ulang batas mingguan saat disetujui (bisa saja ada pengajuan lain yang masuk lebih dulu)
            if (! $locked->isHoliday()) {
                $used = Overtime::weekWorkdayHours($locked->user_id, $locked->work_date, $locked->id);
                $max = config('nashtatrack.overtime.max_weekly');
                if ($used + $locked->planned_hours > $max) {
                    throw ValidationException::withMessages([
                        'status' => "Melebihi batas {$max} jam/minggu: sudah ".jam($used).', diajukan '.jam($locked->planned_hours).'.',
                    ]);
                }
            }

            $locked->update([
                'status' => Overtime::APPROVED,
                'review_note' => $note,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            // Lembur susulan / hari ini yang absensinya sudah lengkap langsung direalisasikan
            return $this->realize($locked);
        });
    }

    public function reject(Overtime $overtime, User $reviewer, string $note): Overtime
    {
        if ($overtime->status !== Overtime::SUBMITTED) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini tidak berstatus Diajukan.']);
        }

        $overtime->update([
            'status' => Overtime::REJECTED,
            'review_note' => $note,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        return $overtime;
    }

    /**
     * REALISASI: jam lembur yang dibayar = irisan waktu kehadiran (check-in s.d. check-out)
     * dengan jadwal lembur yang disetujui. Tidak bisa lebih dari jam yang disetujui.
     *
     * Contoh: disetujui 17:00–20:00, check-out 19:40 → realisasi 2 jam 40 menit.
     */
    public function realize(Overtime $overtime): Overtime
    {
        if (! in_array($overtime->status, [Overtime::APPROVED, Overtime::DONE, Overtime::MISSED], true)) {
            return $overtime;
        }

        $attendance = Attendance::where('user_id', $overtime->user_id)
            ->whereDate('date', $overtime->work_date)->first();

        // Absensi belum lengkap: kembali menunggu (misalnya absensi direset)
        if (! $attendance?->check_in || ! $attendance?->check_out) {
            if ($overtime->status !== Overtime::APPROVED) {
                $overtime->update(['status' => Overtime::APPROVED, 'actual_hours' => null,
                    'hourly_rate' => null, 'pay_amount' => null, 'realized_at' => null]);
            }

            return $overtime;
        }

        $from = max(Overtime::minutes($overtime->start_time), Overtime::minutes($attendance->check_in));
        $to = min(Overtime::minutes($overtime->end_time), Overtime::minutes($attendance->check_out));
        $hours = round(max(0, $to - $from) / 60, 2);

        $rate = OvertimePay::hourlyRate($overtime->user->salary);

        $overtime->update([
            'status' => $hours > 0 ? Overtime::DONE : Overtime::MISSED,
            'actual_hours' => $hours,
            'hourly_rate' => $rate,
            'pay_amount' => $hours > 0 ? OvertimePay::pay($rate, $hours, $overtime->day_type) : 0,
            'realized_at' => now(),
        ]);

        return $overtime;
    }

    /** Hitung ulang lembur seorang karyawan pada tanggal tertentu (dipanggil saat absensi berubah) */
    public function realizeFor(int $userId, Carbon|string $date): void
    {
        $overtime = Overtime::with('user')->where('user_id', $userId)->whereDate('work_date', $date)
            ->whereIn('status', [Overtime::APPROVED, Overtime::DONE, Overtime::MISSED])->first();
        if ($overtime) {
            $this->realize($overtime);
        }
    }

    /**
     * Sinkronisasi otomatis: lembur Disetujui yang tanggalnya sudah lewat dicek ke absensi.
     * Jika tetap tidak ada absensi lengkap → Tidak terlaksana.
     */
    public function syncPast(): void
    {
        Overtime::with('user')->where('status', Overtime::APPROVED)
            ->whereDate('work_date', '<', today()->toDateString())
            ->get()
            ->each(function (Overtime $overtime) {
                $this->realize($overtime);
                if ($overtime->status === Overtime::APPROVED) {
                    $overtime->update(['status' => Overtime::MISSED, 'actual_hours' => 0, 'pay_amount' => 0, 'realized_at' => now()]);
                }
            });
    }

    /** Gaji diubah Admin → upah lembur yang sudah selesai tapi belum punya nilai dihitung ulang */
    public function refreshPay(User $user): void
    {
        $rate = OvertimePay::hourlyRate($user->salary);

        $user->overtimes()->where('status', Overtime::DONE)->whereNull('pay_amount')->get()
            ->each(fn (Overtime $o) => $o->update([
                'hourly_rate' => $rate,
                'pay_amount' => OvertimePay::pay($rate, (float) $o->actual_hours, $o->day_type),
            ]));
    }
}
