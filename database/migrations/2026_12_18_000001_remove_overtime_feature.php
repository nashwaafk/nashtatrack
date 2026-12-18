<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Lembur dihapus dari NashTaTrack.
 * - Tabel pengajuan lembur (overtimes) dihapus beserta datanya.
 * - Kolom gaji karyawan (users.salary) dihapus karena hanya dipakai untuk upah lembur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('overtimes');

        if (Schema::hasColumn('users', 'salary')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('salary');
            });
        }
    }

    public function down(): void
    {
        // Mengembalikan struktur saja (data lembur & gaji yang sudah dihapus tidak kembali)
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('salary')->nullable()->after('job_title');
        });

        Schema::create('overtimes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 15)->unique()->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('planned_hours', 4, 2);
            $table->enum('day_type', ['Hari kerja', 'Hari libur'])->default('Hari kerja');
            $table->string('reason', 300);
            $table->enum('status', ['Diajukan', 'Disetujui', 'Ditolak', 'Dibatalkan', 'Selesai', 'Tidak terlaksana'])->default('Diajukan');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('actual_hours', 4, 2)->nullable();
            $table->unsignedBigInteger('hourly_rate')->nullable();
            $table->unsignedBigInteger('pay_amount')->nullable();
            $table->timestamp('realized_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'work_date']);
        });
    }
};
