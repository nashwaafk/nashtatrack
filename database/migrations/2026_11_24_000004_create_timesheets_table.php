<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // TRANSAKSI INTI (header): satu timesheet = satu hari kerja satu Engineer
        Schema::create('timesheets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 15)->unique()->nullable();   // TS-0001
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

        // TRANSAKSI INTI (detail): baris tugas + jam + uraian
        Schema::create('timesheet_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timesheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->restrictOnDelete();
            $table->decimal('hours', 4, 1);
            $table->string('activity', 200);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timesheet_lines');
        Schema::dropIfExists('timesheets');
    }
};
