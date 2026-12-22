<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder awal NashTaTrack.
 * Semua tanggal RELATIF terhadap hari ini supaya kondisi proyek
 * (selesai, berjalan, terlambat, menunggu verifikasi) selalu konsisten
 * kapan pun `php artisan migrate:fresh --seed` dijalankan.
 * Kata sandi semua akun: NashTa123!
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $t = today();
        $d = fn (int $days) => $t->copy()->addDays($days)->toDateString();

        /* ---------------- 1. Akun (4 peran, 5 Engineer) ---------------- */
        $user = fn (array $a) => User::create($a + ['password' => 'Demo123!', 'status' => 'Aktif']);

        $engRizky  = $user(['nik' => 'NST-001', 'name' => 'Rizky',    'email' => 'rizky@nashtatrack.id',    'username' => 'rizky',    'phone' => '0812-0000-0001', 'job_title' => 'Infrastructure Engineer', 'department' => 'Infrastructure',  'role' => 'engineer', 'joined_at' => '2025-01-15']);
        $engHasya  = $user(['nik' => 'NST-002', 'name' => 'Hasya',    'email' => 'hasya@nashtatrack.id',    'username' => 'hasya',    'phone' => '0812-0000-0002', 'job_title' => 'Data Engineer',           'department' => 'Data & AI',       'role' => 'engineer', 'joined_at' => '2025-03-20']);
        $pm        = $user(['nik' => 'NST-003', 'name' => 'PM',       'email' => 'pm@nashtatrack.id',       'username' => 'pm',       'phone' => '0812-0000-0003', 'job_title' => 'Project Manager',         'department' => 'PMO',             'role' => 'pm',       'joined_at' => '2024-10-10']);
        $user(['nik' => 'NST-004', 'name' => 'Owner', 'email' => 'owner@nashtatrack.id', 'username' => 'owner', 'phone' => '0812-0000-0004', 'job_title' => 'Management', 'department' => 'Management', 'role' => 'owner', 'joined_at' => '2024-01-10']);
        $admin     = $user(['nik' => 'NST-005', 'name' => 'HR Admin', 'email' => 'admin.hr@nashtatrack.id', 'username' => 'admin.hr', 'phone' => '0812-0000-0005', 'job_title' => 'HR Administrator',        'department' => 'Human Resources', 'role' => 'admin',    'joined_at' => '2024-08-14']);
        $engAbelto = $user(['nik' => 'NST-006', 'name' => 'Abelto',   'email' => 'abelto@nashtatrack.id',   'username' => 'abelto',   'phone' => '0812-0000-0006', 'job_title' => 'DevOps Engineer',         'department' => 'Cloud & DevOps',  'role' => 'engineer', 'joined_at' => '2025-06-01']);
        $engNashwa = $user(['nik' => 'NST-007', 'name' => 'Nashwa',   'email' => 'nashwa@nashtatrack.id',   'username' => 'nashwa',   'phone' => '0812-0000-0007', 'job_title' => 'Backend Engineer',        'department' => 'Engineering',     'role' => 'engineer', 'joined_at' => '2025-07-01']);
        $engSatria = $user(['nik' => 'NST-008', 'name' => 'Satria',   'email' => 'satria@nashtatrack.id',   'username' => 'satria',   'phone' => '0812-0000-0008', 'job_title' => 'Network Engineer',        'department' => 'Infrastructure',  'role' => 'engineer', 'joined_at' => '2025-08-01']);

        /* ---------------- 2. Klien ---------------- */
        $cA = Client::create(['code' => 'CLT-001', 'name' => 'Klien A', 'sector' => 'Pemerintahan', 'pic_name' => 'PIC Klien A', 'email' => 'pic.a@nashtatrack.id', 'phone' => '021-0000-0001', 'procurement' => 'LPSE']);
        $cB = Client::create(['code' => 'CLT-002', 'name' => 'Klien B', 'sector' => 'BUMN',         'pic_name' => 'PIC Klien B', 'email' => 'pic.b@nashtatrack.id', 'phone' => '021-0000-0002', 'procurement' => 'Portal pengadaan BUMN']);
        $cC = Client::create(['code' => 'CLT-003', 'name' => 'Klien C', 'sector' => 'Swasta',       'pic_name' => 'PIC Klien C', 'email' => 'pic.c@nashtatrack.id', 'phone' => '021-0000-0003', 'procurement' => 'Quotation langsung']);
        $cD = Client::create(['code' => 'CLT-004', 'name' => 'Klien D', 'sector' => 'Kesehatan',    'pic_name' => 'PIC Klien D', 'email' => 'pic.d@nashtatrack.id', 'phone' => '021-0000-0004', 'procurement' => 'LPSE']);

        /* ---------------- 3. Proyek (2 Selesai, 2 Berjalan) ---------------- */
        $p1 = Project::create(['code' => 'PRJ-001', 'name' => 'Implementasi Monitoring A', 'client_id' => $cA->id, 'pm_id' => $pm->id, 'start_date' => $d(-90), 'end_date' => $d(-10), 'status' => 'Selesai',  'contract_value' => 450_000_000,   'notes' => 'Implementasi pemantauan infrastruktur telah selesai dan diserahterimakan']);
        $p2 = Project::create(['code' => 'PRJ-002', 'name' => 'Integrasi Aplikasi B',      'client_id' => $cB->id, 'pm_id' => $pm->id, 'start_date' => $d(-35), 'end_date' => $d(54),  'status' => 'Berjalan', 'contract_value' => 1_200_000_000, 'notes' => 'Integrasi aplikasi dan pengujian API']);
        $p3 = Project::create(['code' => 'PRJ-003', 'name' => 'Migrasi Cloud C',           'client_id' => $cC->id, 'pm_id' => $pm->id, 'start_date' => $d(-80), 'end_date' => $d(-5),  'status' => 'Selesai',  'contract_value' => 2_100_000_000, 'notes' => 'Migrasi environment cloud selesai tepat waktu']);
        $p4 = Project::create(['code' => 'PRJ-004', 'name' => 'Pemeliharaan Jaringan D',   'client_id' => $cD->id, 'pm_id' => $pm->id, 'start_date' => $d(-70), 'end_date' => $d(-12), 'status' => 'Berjalan', 'contract_value' => 850_000_000,   'notes' => 'Managed service jaringan rumah sakit, melewati tenggat kontrak']);

        /* ---------------- 4. Tugas ---------------- */
        $task = fn (Project $p, User $u, array $a) => Task::create($a + ['project_id' => $p->id, 'assignee_id' => $u->id]);

        // PRJ-001 (Selesai - semua tugas 100% Terverifikasi)
        $t1 = $task($p1, $engRizky, ['name' => 'Konfigurasi monitoring server', 'due_date' => $d(-20), 'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Konfigurasi agen pemantauan selesai.']);
        $t2 = $task($p1, $engRizky, ['name' => 'Validasi konektivitas server',  'due_date' => $d(-15), 'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Konektivitas sudah dicek dan valid.', 'evidence_path' => null]);
        $t4 = $task($p1, $engHasya, ['name' => 'Penerapan alert layanan',       'due_date' => $d(-12), 'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Alert layanan berhasil diuji.']);

        // PRJ-002 (Berjalan)
        $t3 = $task($p2, $engRizky,  ['name' => 'Pengujian endpoint integrasi', 'due_date' => $d(5), 'progress' => 30, 'status' => 'Dalam Proses',        'description' => 'Uji awal berhasil.', 'issue' => 'Respons lambat pada endpoint.', 'urgency' => 'Sedang']);
        $t5 = $task($p2, $engHasya,  ['name' => 'Pemetaan data integrasi',      'due_date' => $d(7), 'progress' => 75, 'status' => 'Dalam Proses',        'description' => 'Mapping field utama selesai.']);
        $t6 = $task($p2, $engAbelto, ['name' => 'Uji ketahanan API',            'due_date' => $d(8), 'progress' => 40, 'status' => 'Menunggu Verifikasi', 'description' => 'Skenario uji sudah dijalankan.', 'issue' => 'Menunggu akses environment.', 'urgency' => 'Tinggi']);

        // PRJ-003 (Selesai - semua tugas 100% Terverifikasi)
        $t7 = $task($p3, $engAbelto, ['name' => 'Inventarisasi resource cloud',  'due_date' => $d(-14), 'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Inventaris resource sudah diperiksa.']);
        $t8 = $task($p3, $engNashwa, ['name' => 'Persiapan cutover environment', 'due_date' => $d(-8),  'progress' => 100, 'status' => 'Terverifikasi', 'description' => 'Cutover environment berjalan lancar.']);

        // PRJ-004 (Berjalan - melewati tenggat)
        $t9 = $task($p4, $engSatria, ['name' => 'Penggantian switch core', 'due_date' => $d(-14), 'progress' => 80, 'status' => 'Dalam Proses', 'description' => '3 dari 4 switch sudah diganti.', 'issue' => 'Menunggu pengiriman unit dari distributor.', 'urgency' => 'Tinggi']);
        $task($p4, $engNashwa, ['name' => 'Dokumentasi topologi & BAST', 'due_date' => $d(-12), 'progress' => 0, 'status' => 'Ditugaskan']);

        /* ---------------- 5. Aktivitas terakhir & catatan revisi PM ---------------- */
        foreach ([[$t1, -18], [$t2, -14], [$t3, -1], [$t4, -11], [$t5, -1], [$t6, -1], [$t7, -12], [$t8, -6], [$t9, -4]] as [$tk, $day]) {
            $tk->update(['last_activity_at' => $d($day)]);
        }
        // Tugas yang dikembalikan PM untuk direvisi → muncul di "Catatan revisi PM" (My Workday)
        $t3->update(['review_note' => 'Lampirkan hasil uji respons endpoint sebelum diajukan ulang.']);

        /* ---------------- 6. Kehadiran & koreksi ---------------- */
        foreach ([
            [$engHasya,  '08:20', null],
            [$pm,        '08:03', null],
            [$admin,     '08:14', null],
            [$engAbelto, '08:16', '17:25'],
            [$engNashwa, '07:58', null],
            [$engSatria, '08:05', '17:15'],
        ] as [$u, $in, $out]) {
            Attendance::create(['user_id' => $u->id, 'date' => $d(0), 'check_in' => $in, 'check_out' => $out, 'location' => 'Site Pelanggan', 'status' => 'Hadir']);
        }
        Attendance::create(['user_id' => $engRizky->id, 'date' => $d(-1), 'check_in' => '08:42', 'check_out' => '17:10', 'location' => 'Site Pelanggan', 'status' => 'Hadir']);
        Attendance::create(['user_id' => $engHasya->id, 'date' => $d(-1), 'check_in' => null,    'check_out' => '17:06', 'location' => 'Site Pelanggan', 'status' => 'Perlu koreksi']);

        AttendanceCorrection::create(['user_id' => $engHasya->id, 'date' => $d(-1), 'before_in' => null, 'before_out' => '17:06', 'after_in' => '08:32', 'after_out' => '17:06', 'reason' => 'Check-in gagal tersimpan saat jaringan terputus.', 'status' => 'Menunggu']);

        /* ---------------- 7. Riwayat kehadiran 2 minggu terakhir (untuk rekap & produktivitas) ---------------- */
        $pattern = [
            [$engRizky,  ['07:52', '07:58', '08:12', '07:49', '07:55', '08:03', '07:57', '07:50']],
            [$engHasya,  ['08:05', '07:59', '08:18', '08:25', '07:56', '08:09', '08:31', '07:58']],
            [$engAbelto, ['07:45', '07:51', '07:48', '07:59', '08:02', '07:47', '07:53', '07:55']],
            [$engNashwa, ['07:50', '07:54', '07:59', '07:46', '07:57', '08:01', '07:52', '07:48']],
            [$engSatria, ['08:08', '08:15', '07:58', '08:04', '08:22', '07:55', '08:11', '08:02']],
        ];
        foreach ($pattern as [$u, $times]) {
            $date = $t->copy()->subDays(2);
            foreach ($times as $in) {
                while ($date->isWeekend()) {
                    $date->subDay();
                }
                Attendance::firstOrCreate(
                    ['user_id' => $u->id, 'date' => $date->toDateString()],
                    ['check_in' => $in, 'check_out' => '17:0'.random_int(0, 9), 'location' => 'Site Pelanggan', 'status' => 'Hadir']
                );
                $date->subDay();
            }
        }
    }
}