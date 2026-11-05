<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kerja', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->string('nama_jadwal', 30);
            $table->time('jam_masuk');
            $table->time('jam_pulang');
            $table->unsignedSmallInteger('toleransi_terlambat')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            // Sesuai diagram: tabel ini tanpa timestamps.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kerja');
    }
};