<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MASTER DATA 3: Proyek. budget_hours berperan seperti "stok".
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 15)->unique();          // PRJ-001
            $table->string('name', 100)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('pm_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['Direncanakan', 'Berjalan', 'Ditunda', 'Selesai'])->default('Direncanakan');
            $table->unsignedInteger('budget_hours');       // anggaran jam kerja (man-hour)
            $table->unsignedBigInteger('contract_value');  // nilai kontrak (Rp)
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
