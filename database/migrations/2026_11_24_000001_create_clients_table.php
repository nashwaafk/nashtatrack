<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MASTER DATA 2: Klien (segmen pelanggan NashTa dari hasil wawancara)
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();          // CLT-001
            $table->string('name', 100)->unique();
            $table->enum('sector', ['Pemerintahan', 'BUMN', 'Swasta', 'Kesehatan', 'Lainnya']);
            $table->string('pic_name', 80);
            $table->string('email', 100);
            $table->string('phone', 20);
            $table->enum('procurement', ['LPSE', 'Portal pengadaan BUMN', 'Quotation langsung', 'E-katalog']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
