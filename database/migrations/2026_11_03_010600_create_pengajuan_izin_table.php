<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('karyawan_id');

            $table->string('jenis_izin', 30)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('keterangan');
            $table->string('file_lampiran_path', 255)->nullable();

            $table->enum('status', ['Pending', 'Disetujui', 'Ditolak'])->default('Pending');
            $table->dateTime('diproses_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();

            $table->timestamps();

            $table->foreign('karyawan_id', 'fk_pengajuan_izin_karyawan1')
                ->references('id')->on('karyawan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izin');
    }
};