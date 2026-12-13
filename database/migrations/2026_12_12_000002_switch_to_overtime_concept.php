<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KONSEP BARU: jam hanya dipakai untuk LEMBUR.
 * - Hapus semua konsep jam proyek (anggaran jam, estimasi jam tugas, jam di timesheet).
 * - Tambah gaji bulanan karyawan (dasar upah lembur, PP 35/2021: upah sejam = 1/173 x upah sebulan).
 * - Tambah tabel pengajuan lembur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('budget_hours');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('est_hours');
        });

        Schema::table('timesheet_lines', function (Blueprint $table) {
            $table->dropColumn('hours');
        });

        Schema::table('users', function (Blueprint $table) {
            // Upah sebulan (gaji pokok + tunjangan tetap), dalam Rupiah
            $table->unsignedBigInteger('salary')->nullable()->after('job_title');
        });

        // TRANSAKSI INTI: pengajuan lembur
        Schema::create('overtimes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 15)->unique()->nullable();          // LBR-0001
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('planned_hours', 4, 2);                       // durasi rencana
            $table->enum('day_type', ['Hari kerja', 'Hari libur'])->default('Hari kerja');
            $table->string('reason', 300);
            $table->enum('status', ['Diajukan', 'Disetujui', 'Ditolak', 'Dibatalkan', 'Selesai', 'Tidak terlaksana'])
                ->default('Diajukan');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('actual_hours', 4, 2)->nullable();            // realisasi dari absensi
            $table->unsignedBigInteger('hourly_rate')->nullable();        // upah sejam saat dihitung
            $table->unsignedBigInteger('pay_amount')->nullable();         // upah lembur (Rp)
            $table->timestamp('realized_at')->nullable();
            $table->timestamps();

            // 1 pengajuan aktif per hari dicek di OvertimeRequest
            // (pengajuan Ditolak/Dibatalkan boleh diajukan ulang di tanggal yang sama)
            $table->index(['user_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtimes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('salary');
        });

        Schema::table('timesheet_lines', function (Blueprint $table) {
            $table->decimal('hours', 4, 1)->default(0);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->decimal('est_hours', 6, 1)->default(0);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedInteger('budget_hours')->default(0);
        });
    }
};
