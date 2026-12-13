<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Client;
use App\Models\Overtime;
use App\Models\Project;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\User;
use App\Services\OvertimeService;
use Illuminate\Database\Seeder;

/**
 * Data demo. Semua tanggal RELATIF terhadap hari ini supaya kondisi demo
 * (proyek terlambat, laporan & lembur menunggu persetujuan) selalu sama
 * kapan pun `php artisan migrate:fresh --seed` dijalankan.
 * Kata sandi semua akun: Demo123!
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $t = today();
        $d = fn (int $days) => $t->copy()->addDays($days)->toDateString();

        /* ---------------- 1. Akun (4 peran) ---------------- */
        $user = fn (array $a) => User::create($a + ['password' => 'Demo123!', 'status' => 'Aktif']);

        $engA = $user(['nik' => 'NST-001', 'name' => 'Engineer Demo A', 'email' => 'engineer@nashtatrack.demo', 'username' => 'engineer.a', 'phone' => '0812-0000-0001', 'job_title' => 'Infrastructure Engineer', 'salary' => 8_650_000, 'department' => 'Infrastructure', 'role' => 'engineer', 'joined_at' => '2025-01-15']);
        $engB = $user(['nik' => 'NST-002', 'name' => 'Engineer Demo B', 'email' => 'engineer.b@nashtatrack.demo', 'username' => 'engineer.b', 'phone' => '0812-0000-0002', 'job_title' => 'Data Engineer', 'salary' => 10_380_000, 'department' => 'Data & AI', 'role' => 'engineer', 'joined_at' => '2025-03-20']);
        $pm = $user(['nik' => 'NST-003', 'name' => 'PM Demo', 'email' => 'pm@nashtatrack.demo', 'username' => 'pm.demo', 'phone' => '0812-0000-0003', 'job_title' => 'Project Manager', 'salary' => 15_570_000, 'department' => 'PMO', 'role' => 'pm', 'joined_at' => '2024-10-10']);
        $user(['nik' => 'NST-004', 'name' => 'Owner Demo', 'email' => 'owner@nashtatrack.demo', 'username' => 'owner.demo', 'phone' => '0812-0000-0004', 'job_title' => 'Management', 'department' => 'Management', 'role' => 'owner', 'joined_at' => '2024-01-10']);
        $admin = $user(['nik' => 'NST-005', 'name' => 'HR Admin Demo', 'email' => 'admin.hr@nashtatrack.demo', 'username' => 'hr.demo', 'phone' => '0812-0000-0005', 'job_title' => 'HR Administrator', 'department' => 'Human Resources', 'role' => 'admin', 'joined_at' => '2024-08-14']);
        $engC = $user(['nik' => 'NST-006', 'name' => 'Engineer Demo C', 'email' => 'engineer.c@nashtatrack.demo', 'username' => 'engineer.c', 'phone' => '0812-0000-0006', 'job_title' => 'DevOps Engineer', 'salary' => 7_785_000, 'department' => 'Cloud & DevOps', 'role' => 'engineer', 'joined_at' => '2025-06-01']);

        /* ---------------- 2. Klien ---------------- */
        $cA = Client::create(['code' => 'CLT-001', 'name' => 'Klien A (simulasi)', 'sector' => 'Pemerintahan', 'pic_name' => 'PIC Klien A', 'email' => 'pic.a@example.test', 'phone' => '021-0000-0001', 'procurement' => 'LPSE']);
        $cB = Client::create(['code' => 'CLT-002', 'name' => 'Klien B (simulasi)', 'sector' => 'BUMN', 'pic_name' => 'PIC Klien B', 'email' => 'pic.b@example.test', 'phone' => '021-0000-0002', 'procurement' => 'Portal pengadaan BUMN']);
        $cC = Client::create(['code' => 'CLT-003', 'name' => 'Klien C (simulasi)', 'sector' => 'Swasta', 'pic_name' => 'PIC Klien C', 'email' => 'pic.c@example.test', 'phone' => '021-0000-0003', 'procurement' => 'Quotation langsung']);
        $cD = Client::create(['code' => 'CLT-004', 'name' => 'Klien D (simulasi)', 'sector' => 'Kesehatan', 'pic_name' => 'PIC Klien D', 'email' => 'pic.d@example.test', 'phone' => '021-0000-0004', 'procurement' => 'LPSE']);

        /* ---------------- 3. Proyek ---------------- */
        $p1 = Project::create(['code' => 'PRJ-001', 'name' => 'Implementasi Monitoring A', 'client_id' => $cA->id, 'pm_id' => $pm->id, 'start_date' => $d(-55), 'end_date' => $d(39), 'status' => 'Berjalan', 'contract_value' => 450_000_000, 'notes' => 'Implementasi pemantauan infrastruktur']);
        $p2 = Project::create(['code' => 'PRJ-002', 'name' => 'Integrasi Aplikasi B', 'client_id' => $cB->id, 'pm_id' => $pm->id, 'start_date' => $d(-35), 'end_date' => $d(54), 'status' => 'Berjalan', 'contract_value' => 1_200_000_000, 'notes' => 'Integrasi aplikasi dan pengujian API']);
        $p3 = Project::create(['code' => 'PRJ-003', 'name' => 'Migrasi Cloud C', 'client_id' => $cC->id, 'pm_id' => $pm->id, 'start_date' => $d(-23), 'end_date' => $d(85), 'status' => 'Berjalan', 'contract_value' => 2_100_000_000, 'notes' => 'Migrasi environment cloud']);
        $p4 = Project::create(['code' => 'PRJ-004', 'name' => 'Pemeliharaan Jaringan D', 'client_id' => $cD->id, 'pm_id' => $pm->id, 'start_date' => $d(-70), 'end_date' => $d(-12), 'status' => 'Berjalan', 'contract_value' => 850_000_000, 'notes' => 'Managed service jaringan rumah sakit, melewati tenggat kontrak']);

        /* ---------------- 4. Tugas ---------------- */
        $task = fn (Project $p, User $u, array $a) => Task::create($a + ['project_id' => $p->id, 'assignee_id' => $u->id]);

        $t1 = $task($p1, $engA, ['name' => 'Konfigurasi monitoring server', 'due_date' => $d(3), 'progress' => 60, 'status' => 'Dalam Proses', 'description' => 'Konfigurasi agen pemantauan.']);
        $t2 = $task($p1, $engA, ['name' => 'Validasi konektivitas server', 'due_date' => $d(2), 'progress' => 100, 'status' => 'Menunggu Verifikasi', 'description' => 'Konektivitas sudah dicek.', 'evidence_path' => null]);
        $t3 = $task($p2, $engA, ['name' => 'Pengujian endpoint integrasi', 'due_date' => $d(5), 'progress' => 30, 'status' => 'Dalam Proses', 'description' => 'Uji awal berhasil.', 'issue' => 'Respons lambat pada endpoint.', 'urgency' => 'Sedang']);
        $t4 = $task($p1, $engB, ['name' => 'Penerapan alert layanan', 'due_date' => $d(4), 'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Alert layanan berhasil diuji.']);
        $t5 = $task($p2, $engB, ['name' => 'Pemetaan data integrasi', 'due_date' => $d(7), 'progress' => 75, 'status' => 'Dalam Proses', 'description' => 'Mapping field utama selesai.']);
        $t6 = $task($p2, $engC, ['name' => 'Uji ketahanan API', 'due_date' => $d(8), 'progress' => 40, 'status' => 'Dalam Proses', 'description' => 'Menyiapkan skenario uji.', 'issue' => 'Menunggu akses environment.', 'urgency' => 'Tinggi']);
        $t7 = $task($p3, $engC, ['name' => 'Inventarisasi resource cloud', 'due_date' => $d(1), 'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Inventaris resource sudah diperiksa.']);
        $t8 = $task($p3, $engC, ['name' => 'Persiapan cutover environment', 'due_date' => $d(6), 'progress' => 15, 'status' => 'Dalam Proses', 'description' => 'Pemeriksaan prasyarat berlangsung.']);
        $t9 = $task($p4, $engB, ['name' => 'Penggantian switch core', 'due_date' => $d(-14), 'progress' => 80, 'status' => 'Dalam Proses', 'description' => '3 dari 4 switch sudah diganti.', 'issue' => 'Menunggu pengiriman unit dari distributor.', 'urgency' => 'Tinggi']);
        $task($p4, $engC, ['name' => 'Dokumentasi topologi & BAST', 'due_date' => $d(-12), 'progress' => 0, 'status' => 'Ditugaskan']);

        /* ---------------- 5. Laporan harian (timesheet tanpa jam) ---------------- */
        $ts = function (User $u, int $day, string $status, array $lines, ?string $review = null) use ($d, $pm) {
            $sheet = Timesheet::create([
                'user_id' => $u->id, 'work_date' => $d($day), 'status' => $status, 'review_note' => $review,
                'submitted_at' => $status === 'Draft' ? null : now(),
                'reviewed_by' => in_array($status, ['Disetujui', 'Ditolak']) ? $pm->id : null,
                'reviewed_at' => in_array($status, ['Disetujui', 'Ditolak']) ? now() : null,
            ]);
            foreach ($lines as [$task, $activity]) {
                $sheet->lines()->create(['task_id' => $task->id, 'activity' => $activity]);
            }
        };

        $ts($engA, -4, 'Disetujui', [[$t1, 'Instalasi agen monitoring di 4 server'], [$t2, 'Cek konektivitas awal']]);
        $ts($engA, -3, 'Disetujui', [[$t1, 'Konfigurasi threshold alert'], [$t3, 'Menyiapkan skenario uji endpoint']]);
        $ts($engA, -2, 'Disetujui', [[$t2, 'Validasi koneksi antar segmen'], [$t3, 'Uji endpoint tahap 1']]);
        $ts($engA, -1, 'Diajukan', [[$t1, 'Tuning dashboard monitoring'], [$t3, 'Analisis respons lambat endpoint']]);
        $ts($engB, -3, 'Disetujui', [[$t4, 'Konfigurasi rule alert layanan']]);
        $ts($engB, -2, 'Disetujui', [[$t4, 'Uji alert layanan'], [$t5, 'Mapping field data utama']]);
        $ts($engB, -1, 'Ditolak', [[$t5, 'Mapping']], 'Rincian aktivitas kurang jelas, mohon dipecah per kegiatan.');
        $ts($engC, -4, 'Disetujui', [[$t7, 'Inventarisasi VM dan storage']]);
        $ts($engC, -2, 'Disetujui', [[$t6, 'Menyusun skenario uji beban'], [$t8, 'Cek prasyarat cutover']]);
        $ts($engC, -1, 'Diajukan', [[$t6, 'Eksekusi uji beban tahap 1'], [$t8, 'Checklist cutover']]);
        $ts($engB, -4, 'Disetujui', [[$t9, 'Penggantian switch core lantai 2']]);

        /* ---------------- 6. Kehadiran & koreksi ---------------- */
        foreach ([[$engB, '08:20', null], [$pm, '08:03', null], [$admin, '08:14', null], [$engC, '08:16', '17:25']] as [$u, $in, $out]) {
            Attendance::create(['user_id' => $u->id, 'date' => $d(0), 'check_in' => $in, 'check_out' => $out, 'location' => 'Site Pelanggan (seed)', 'status' => 'Hadir']);
        }
        Attendance::create(['user_id' => $engA->id, 'date' => $d(-1), 'check_in' => '08:42', 'check_out' => '17:10', 'location' => 'Site Pelanggan (seed)', 'status' => 'Hadir']);
        Attendance::create(['user_id' => $engB->id, 'date' => $d(-1), 'check_in' => null, 'check_out' => '17:06', 'location' => 'Site Pelanggan (seed)', 'status' => 'Perlu koreksi']);

        AttendanceCorrection::create(['user_id' => $engB->id, 'date' => $d(-1), 'before_in' => null, 'before_out' => '17:06', 'after_in' => '08:32', 'after_out' => '17:06', 'reason' => 'Check-in gagal tersimpan saat jaringan terputus.', 'status' => 'Menunggu']);

        /* ---------------- 7. Lembur (transaksi inti) — acuan PP 35/2021 ---------------- */
        // Tanggal hari kerja / hari libur dicari relatif dari hari ini supaya jenis harinya selalu benar
        $prevWorkday = function (int $n) use ($t) {
            $date = $t->copy();
            while ($n > 0) {
                $date->subDay();
                if ($date->isWeekday()) {
                    $n--;
                }
            }

            return $date;
        };
        $nextWorkday = function (int $n) use ($t) {
            $date = $t->copy();
            while ($n > 0) {
                $date->addDay();
                if ($date->isWeekday()) {
                    $n--;
                }
            }

            return $date;
        };
        $lastSaturday = $t->copy()->subDay()->previous(\Illuminate\Support\Carbon::SATURDAY);

        $ot = fn (User $u, $date, string $start, string $end, ?Project $p, string $status, string $reason, ?string $note = null) => Overtime::create([
            'user_id' => $u->id, 'project_id' => $p?->id, 'work_date' => $date->toDateString(),
            'start_time' => $start, 'end_time' => $end, 'planned_hours' => Overtime::duration($start, $end),
            'day_type' => Overtime::dayTypeFor($date), 'reason' => $reason, 'status' => $status,
            'review_note' => $note,
            'reviewed_by' => in_array($status, [Overtime::SUBMITTED, Overtime::CANCELLED]) ? null : $pm->id,
            'reviewed_at' => in_array($status, [Overtime::SUBMITTED, Overtime::CANCELLED]) ? null : now(),
        ]);

        // Absensi pada hari lembur → dasar realisasi
        $presence = function (User $u, $date, string $in, string $out) {
            Attendance::updateOrCreate(['user_id' => $u->id, 'date' => $date->toDateString()],
                ['check_in' => $in, 'check_out' => $out, 'location' => 'Site Pelanggan (seed)', 'status' => 'Hadir']);
        };

        $service = app(OvertimeService::class);
        $realized = [];

        // Selesai: disetujui 17:00–20:00, pulang 19:40 → realisasi 2 jam 40 mnt (hari kerja)
        $presence($engA, $prevWorkday(3), '08:05', '19:40');
        $realized[] = $ot($engA, $prevWorkday(3), '17:00', '20:00', $p1, Overtime::APPROVED, 'Instalasi agen monitoring di server produksi di luar jam operasional klien.');

        // Selesai: lembur hari libur (Sabtu) 09:00–15:00 = 6 jam, pengali 2x
        $presence($engB, $lastSaturday, '08:55', '15:10');
        $realized[] = $ot($engB, $lastSaturday, '09:00', '15:00', $p4, Overtime::APPROVED, 'Penggantian switch core saat rumah sakit tidak beroperasi penuh.');

        // Selesai: 4 jam penuh di hari kerja
        $presence($engC, $prevWorkday(2), '08:10', '21:15');
        $realized[] = $ot($engC, $prevWorkday(2), '17:00', '21:00', $p2, Overtime::APPROVED, 'Eksekusi uji beban API di luar jam sibuk agar tidak mengganggu pengguna.');

        foreach ($realized as $overtime) {
            $service->realize($overtime->load('user'));
        }

        // Tidak terlaksana: disetujui tapi tidak ada absensi di tanggal tsb.
        $ot($engB, $prevWorkday(4), '17:00', '19:00', $p2, Overtime::MISSED, 'Finalisasi pemetaan data integrasi.')
            ->update(['actual_hours' => 0, 'pay_amount' => 0, 'realized_at' => now()]);

        // Ditolak
        $ot($engC, $prevWorkday(1), '17:00', '20:00', $p3, Overtime::REJECTED, 'Checklist cutover environment.',
            'Checklist cutover bisa dikerjakan di jam kerja besok.');

        // Menunggu persetujuan PM (muncul di antrean & dashboard PM)
        $ot($engA, $nextWorkday(1), '17:00', '20:00', $p2, Overtime::SUBMITTED, 'Analisis respons lambat endpoint integrasi bersama tim klien.');
        $ot($engB, $nextWorkday(2), '17:30', '21:30', $p4, Overtime::SUBMITTED, 'Pemasangan switch pengganti setelah unit tiba dari distributor.');

        // Sudah disetujui, menunggu hari H
        $ot($engC, $nextWorkday(1), '17:00', '19:00', $p3, Overtime::APPROVED, 'Persiapan cutover environment tahap 1.');
    }
}
