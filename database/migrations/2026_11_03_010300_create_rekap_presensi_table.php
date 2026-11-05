<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_presensi', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('jadwal_kerja_id');
            $table->integer('karyawan_id');

            $table->date('tanggal_presensi');
            $table->dateTime('waktu_masuk')->nullable();
            $table->dateTime('waktu_keluar')->nullable();

            $table->enum('status_kehadiran', ['Hadir', 'Tidak-Hadir', 'Izin', 'Cuti']);
            $table->unsignedInteger('menit_terlambat')->nullable();
            $table->string('catatan', 100)->nullable();

            $table->timestamps();

            // Satu rekap per karyawan per hari.
            $table->unique(['karyawan_id', 'tanggal_presensi'], 'uq_rekap_karyawan_tanggal');

            $table->foreign('karyawan_id', 'fk_rekap_presensi_karyawan1')
                ->references('id')->on('karyawan')
                ->restrictOnDelete();

            $table->foreign('jadwal_kerja_id', 'fk_rekap_presensi_jadwal_kerja1')
                ->references('id')->on('jadwal_kerja')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_presensi');
    }
};