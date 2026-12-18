<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Mulai simulasi dari nol: HANYA membuat akun (4 peran).
 * Tidak ada klien, proyek, tugas, laporan harian, absensi, maupun lembur.
 *
 * Jalankan:  php artisan migrate:fresh --seed --seeder=FreshStartSeeder
 * Kata sandi semua akun: Demo123!
 */
class FreshStartSeeder extends Seeder
{
    public function run(): void
    {
        $user = fn (array $a) => User::create($a + ['password' => 'Demo123!', 'status' => 'Aktif']);

        $user(['nik' => 'NST-001', 'name' => 'Engineer Demo A', 'email' => 'engineer@nashtatrack.demo', 'username' => 'engineer.a', 'phone' => '0812-0000-0001', 'job_title' => 'Infrastructure Engineer', 'salary' => 8_650_000, 'department' => 'Infrastructure', 'role' => 'engineer', 'joined_at' => '2025-01-15']);
        $user(['nik' => 'NST-002', 'name' => 'Engineer Demo B', 'email' => 'engineer.b@nashtatrack.demo', 'username' => 'engineer.b', 'phone' => '0812-0000-0002', 'job_title' => 'Data Engineer', 'salary' => 10_380_000, 'department' => 'Data & AI', 'role' => 'engineer', 'joined_at' => '2025-03-20']);
        $user(['nik' => 'NST-003', 'name' => 'PM Demo', 'email' => 'pm@nashtatrack.demo', 'username' => 'pm.demo', 'phone' => '0812-0000-0003', 'job_title' => 'Project Manager', 'salary' => 15_570_000, 'department' => 'PMO', 'role' => 'pm', 'joined_at' => '2024-10-10']);
        $user(['nik' => 'NST-004', 'name' => 'Owner Demo', 'email' => 'owner@nashtatrack.demo', 'username' => 'owner.demo', 'phone' => '0812-0000-0004', 'job_title' => 'Management', 'department' => 'Management', 'role' => 'owner', 'joined_at' => '2024-01-10']);
        $user(['nik' => 'NST-005', 'name' => 'HR Admin Demo', 'email' => 'admin.hr@nashtatrack.demo', 'username' => 'hr.demo', 'phone' => '0812-0000-0005', 'job_title' => 'HR Administrator', 'department' => 'Human Resources', 'role' => 'admin', 'joined_at' => '2024-08-14']);
        $user(['nik' => 'NST-006', 'name' => 'Engineer Demo C', 'email' => 'engineer.c@nashtatrack.demo', 'username' => 'engineer.c', 'phone' => '0812-0000-0006', 'job_title' => 'DevOps Engineer', 'salary' => 7_785_000, 'department' => 'Cloud & DevOps', 'role' => 'engineer', 'joined_at' => '2025-06-01']);
    }
}