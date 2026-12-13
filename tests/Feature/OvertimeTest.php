<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Overtime;
use App\Models\User;
use App\Support\OvertimePay;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Jalankan: php artisan test --filter=OvertimeTest
 * Menguji alur & perhitungan lembur sesuai PP 35/2021.
 */
class OvertimeTest extends TestCase
{
    use RefreshDatabase;

    /** Senin, 14 Desember 2026 — hari kerja */
    private const MONDAY = '2026-12-14';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Data demo dibuat seolah hari ini Jumat 11 Des → lembur "hari kerja berikutnya" jatuh di Senin 14 Des
        Carbon::setTestNow('2026-12-11 09:00:00');
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow(self::MONDAY.' 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function as(string $email): User
    {
        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    /* ---------------- Rumus PP 35/2021 ---------------- */

    public function test_upah_sejam_satu_per_173_gaji(): void
    {
        $this->assertSame(50_000, OvertimePay::hourlyRate(8_650_000));
    }

    public function test_pengali_hari_kerja(): void
    {
        // jam ke-1 ×1,5 + 1,5 jam ×2 = 4,5
        $this->assertSame(4.5, OvertimePay::multiplier(2.5, 'Hari kerja'));
        // 4 jam: 1,5 + 3×2 = 7,5
        $this->assertSame(7.5, OvertimePay::multiplier(4, 'Hari kerja'));
    }

    public function test_pengali_hari_libur(): void
    {
        // 10 jam: 8×2 + 1×3 + 1×4 = 23
        $this->assertSame(23.0, OvertimePay::multiplier(10, 'Hari libur'));
        $this->assertSame(1_150_000, OvertimePay::pay(50_000, 10, 'Hari libur'));
    }

    /* ---------------- Validasi pengajuan ---------------- */

    public function test_lembur_hari_kerja_harus_setelah_jam_kerja(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $this->post('/engineer/overtimes', [
            'work_date' => '2026-12-16', 'start_time' => '15:00', 'end_time' => '18:00', 'reason' => 'Deploy aplikasi produksi',
        ])->assertSessionHasErrors('start_time');
    }

    public function test_lembur_hari_kerja_maksimal_4_jam(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $this->post('/engineer/overtimes', [
            'work_date' => '2026-12-16', 'start_time' => '17:00', 'end_time' => '22:00', 'reason' => 'Deploy aplikasi produksi',
        ])->assertSessionHasErrors('end_time');
    }

    public function test_batas_18_jam_per_minggu(): void
    {
        $user = $this->as('engineer@nashtatrack.demo');
        // Minggu 14–20 Des: seed sudah punya 3 jam (Senin, Diajukan). Tambah 4+4+4 → total 15 jam
        foreach (['2026-12-15', '2026-12-16', '2026-12-17'] as $date) {
            $user->overtimes()->create(['work_date' => $date, 'start_time' => '17:00', 'end_time' => '21:00', 'planned_hours' => 4,
                'day_type' => 'Hari kerja', 'reason' => 'Persiapan go-live', 'status' => Overtime::APPROVED]);
        }

        // 15 + 4 = 19 > 18 → ditolak
        $this->post('/engineer/overtimes', [
            'work_date' => '2026-12-18', 'start_time' => '17:00', 'end_time' => '21:00', 'reason' => 'Persiapan go-live',
        ])->assertSessionHasErrors('end_time');

        // 15 + 3 = 18 → boleh
        $this->post('/engineer/overtimes', [
            'work_date' => '2026-12-18', 'start_time' => '17:00', 'end_time' => '20:00', 'reason' => 'Persiapan go-live',
        ])->assertSessionHasNoErrors();
    }

    public function test_sabtu_otomatis_hari_libur_tanpa_batas_mingguan(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $this->post('/engineer/overtimes', [
            'work_date' => '2026-12-19', 'start_time' => '08:00', 'end_time' => '18:00', 'reason' => 'Migrasi data akhir pekan',
        ])->assertSessionHasNoErrors();

        $ot = Overtime::latest('id')->first();
        $this->assertSame('Hari libur', $ot->day_type);
        $this->assertSame(10.0, $ot->planned_hours);
    }

    /* ---------------- Alur: ajukan → setujui → check-out → Selesai ---------------- */

    public function test_alur_lengkap_realisasi_dari_check_out(): void
    {
        $engineer = $this->as('engineer@nashtatrack.demo');   // gaji 8.650.000 → Rp 50.000/jam
        $ot = $engineer->overtimes()->where('status', Overtime::SUBMITTED)->first();   // 14 Des 17:00–20:00
        $this->assertSame(self::MONDAY, $ot->work_date->toDateString());

        $this->as('pm@nashtatrack.demo');
        $this->post("/pm/overtimes/{$ot->id}/approve")->assertRedirect('/pm/overtimes');
        $this->assertSame(Overtime::APPROVED, $ot->fresh()->status);

        // Engineer check-in 08:00, check-out 19:40
        $this->actingAs($engineer);
        $point = ['latitude' => -6.2, 'longitude' => 106.8];
        Carbon::setTestNow(self::MONDAY.' 08:00:00');
        $this->post('/engineer/attendance/check-in', $point);
        Carbon::setTestNow(self::MONDAY.' 19:40:00');
        $this->post('/engineer/attendance/check-out', $point);

        $ot->refresh();
        $this->assertSame(Overtime::DONE, $ot->status);
        $this->assertSame(2.67, $ot->actual_hours);                 // 17:00–19:40
        $this->assertSame(50_000, $ot->hourly_rate);
        $this->assertSame(242_000, $ot->pay_amount);                // (1×1,5 + 1,67×2) × 50.000
    }

    public function test_reset_absensi_membatalkan_realisasi(): void
    {
        $engineer = $this->as('engineer@nashtatrack.demo');
        $ot = $engineer->overtimes()->where('status', Overtime::SUBMITTED)->first();
        $ot->update(['status' => Overtime::APPROVED]);
        Attendance::create(['user_id' => $engineer->id, 'date' => self::MONDAY, 'check_in' => '08:00', 'check_out' => '20:30', 'status' => 'Hadir']);
        app(\App\Services\OvertimeService::class)->realizeFor($engineer->id, self::MONDAY);
        $this->assertSame(Overtime::DONE, $ot->fresh()->status);
        $this->assertSame(3.0, $ot->fresh()->actual_hours);         // maksimal sebesar jam disetujui

        $this->delete('/engineer/attendance/today');
        $this->assertSame(Overtime::APPROVED, $ot->fresh()->status);
        $this->assertNull($ot->fresh()->pay_amount);
    }

    public function test_tanpa_absensi_menjadi_tidak_terlaksana(): void
    {
        $engineer = User::where('email', 'engineer.c@nashtatrack.demo')->first();
        $ot = $engineer->overtimes()->where('status', Overtime::APPROVED)->first();   // dijadwalkan 14 Des

        Carbon::setTestNow('2026-12-15 09:00:00');                 // tanggal lembur sudah lewat
        $this->as('pm@nashtatrack.demo');
        $this->get('/pm/overtimes')->assertOk();                    // memicu sinkronisasi otomatis

        $this->assertSame(Overtime::MISSED, $ot->fresh()->status);
        $this->assertSame(0, $ot->fresh()->pay_amount);
    }

    public function test_pm_menolak_wajib_alasan(): void
    {
        $this->as('pm@nashtatrack.demo');
        $ot = Overtime::where('status', Overtime::SUBMITTED)->first();

        $this->post("/pm/overtimes/{$ot->id}/reject", ['review_note' => ''])->assertSessionHasErrors('review_note');
        $this->post("/pm/overtimes/{$ot->id}/reject", ['review_note' => 'Bisa dikerjakan di jam kerja'])->assertRedirect();
        $this->assertSame(Overtime::REJECTED, $ot->fresh()->status);
    }

    public function test_engineer_tidak_bisa_melihat_lembur_orang_lain(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $other = Overtime::whereHas('user', fn ($q) => $q->where('email', 'engineer.b@nashtatrack.demo'))->first();

        $this->get("/engineer/overtimes/{$other->id}")->assertNotFound();
    }

    public function test_engineer_membatalkan_pengajuan(): void
    {
        $user = $this->as('engineer@nashtatrack.demo');
        $ot = $user->overtimes()->where('status', Overtime::SUBMITTED)->first();

        $this->post("/engineer/overtimes/{$ot->id}/cancel")->assertRedirect('/engineer/overtimes');
        $this->assertSame(Overtime::CANCELLED, $ot->fresh()->status);
    }

    public function test_admin_unduh_rekap_csv(): void
    {
        $this->as('admin.hr@nashtatrack.demo');
        $response = $this->get('/admin/overtimes/export?month=2026-12');

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Upah lembur (Rp)', $response->streamedContent());
    }

    public function test_pm_tidak_bisa_membuka_rekap_upah(): void
    {
        $this->as('pm@nashtatrack.demo');
        $this->get('/admin/overtimes')->assertForbidden();
        $this->get('/owner/overtimes')->assertForbidden();
    }
}
