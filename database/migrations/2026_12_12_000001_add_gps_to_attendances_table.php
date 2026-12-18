<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Titik GPS & alamat saat check-in dan check-out (tracking lokasi absensi Engineer) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('in_lat', 10, 7)->nullable()->after('location');
            $table->decimal('in_lng', 10, 7)->nullable()->after('in_lat');
            $table->unsignedInteger('in_accuracy')->nullable()->after('in_lng');
            $table->string('in_address', 255)->nullable()->after('in_accuracy');
            $table->decimal('out_lat', 10, 7)->nullable()->after('in_address');
            $table->decimal('out_lng', 10, 7)->nullable()->after('out_lat');
            $table->unsignedInteger('out_accuracy')->nullable()->after('out_lng');
            $table->string('out_address', 255)->nullable()->after('out_accuracy');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['in_lat', 'in_lng', 'in_accuracy', 'in_address', 'out_lat', 'out_lng', 'out_accuracy', 'out_address']);
        });
    }
};
