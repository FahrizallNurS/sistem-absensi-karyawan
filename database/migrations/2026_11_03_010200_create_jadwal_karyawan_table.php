<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_karyawan', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('karyawan_id');
            $table->integer('jadwal_kerja_id');

            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai')->nullable();

            $table->timestamps();

            $table->unique(['karyawan_id', 'berlaku_mulai'], 'uq_jadwal_karyawan_mulai');

            $table->foreign('karyawan_id', 'fk_jadwal_karyawan_karyawan1')
                ->references('id')->on('karyawan')
                ->restrictOnDelete();

            $table->foreign('jadwal_kerja_id', 'fk_jadwal_karyawan_jadwal_kerja1')
                ->references('id')->on('jadwal_kerja')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_karyawan');
    }
};