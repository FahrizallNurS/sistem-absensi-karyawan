<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_lembur', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('karyawan_id');

            $table->date('tanggal_lembur');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->text('alasan_lembur');

            $table->enum('status', ['Pending', 'Disetujui', 'Ditolak'])->default('Pending');
            $table->dateTime('diproses_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();

            $table->timestamps();

            $table->foreign('karyawan_id', 'fk_pengajuan_lembur_karyawan1')
                ->references('id')->on('karyawan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_lembur');
    }
};