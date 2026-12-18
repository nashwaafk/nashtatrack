<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Laporan Harian (timesheet) dihapus dari NashTaTrack.
 * Tabel baris aktivitas (timesheet_lines) dihapus lebih dulu karena merujuk ke timesheets.
 * Progres tugas tetap dicatat Engineer lewat halaman Tugas Saya (tasks.last_activity_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('timesheet_lines');
        Schema::dropIfExists('timesheets');
    }

    public function down(): void
    {
        // Mengembalikan struktur saja (data laporan harian yang sudah dihapus tidak kembali)
        Schema::create('timesheets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 15)->unique()->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('work_date');
            $table->string('note', 150)->nullable();
            $table->enum('status', ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'])->default('Draft');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'work_date']);
        });

        Schema::create('timesheet_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timesheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->restrictOnDelete();
            $table->string('activity', 200);
            $table->timestamps();
        });
    }
};