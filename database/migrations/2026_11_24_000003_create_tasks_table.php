<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->date('due_date');
            $table->decimal('est_hours', 6, 1);            // estimasi jam = bobot progres
            $table->unsignedTinyInteger('progress')->default(0);
            $table->enum('status', ['Ditugaskan', 'Dalam Proses', 'Menunggu Verifikasi', 'Revisi', 'Terverifikasi'])
                ->default('Ditugaskan');
            $table->text('issue')->nullable();
            $table->enum('urgency', ['Rendah', 'Sedang', 'Tinggi'])->nullable();
            $table->string('evidence_path')->nullable();
            $table->text('review_note')->nullable();
            $table->date('last_activity_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
