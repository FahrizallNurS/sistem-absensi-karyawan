<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_presensi', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            // Kunci idempotensi: kiriman ulang dari mesin/mobile tidak membuat log ganda.
            $table->char('uuid_presensi', 36);

            $table->integer('karyawan_id');
            $table->integer('registrasi_biometrik_id')->nullable();
            $table->integer('lokasi_kantor_id')->nullable();

            $table->enum('jenis_presensi', ['Masuk', 'Keluar']);
            $table->enum('sumber_presensi', ['Mobile-Gps', 'Iot-Fingerprint']);
            $table->dateTime('waktu_presensi');

            // Log tidak diubah setelah dibuat: hanya created_at.
            $table->timestamp('created_at')->nullable();

            $table->unique('uuid_presensi', 'uq_log_presensi_uuid');
            $table->index('waktu_presensi', 'idx_log_presensi_waktu');

            $table->foreign('karyawan_id', 'fk_log_presensi_karyawan1')
                ->references('id')->on('karyawan')
                ->restrictOnDelete();

            $table->foreign('registrasi_biometrik_id', 'fk_log_presensi_registrasi_biometrik1')
                ->references('id')->on('registrasi_biometrik')
                ->restrictOnDelete();

            $table->foreign('lokasi_kantor_id', 'fk_log_presensi_lokasi_kantor1')
                ->references('id')->on('lokasi_kantor')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_presensi');
    }
};