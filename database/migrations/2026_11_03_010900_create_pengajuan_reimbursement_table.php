<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_reimbursement', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('karyawan_id');

            $table->date('tanggal_transaksi');
            $table->text('keperluan_pengeluaran');
            $table->string('file_lampiran_path', 255);
            $table->decimal('nominal', 15, 2)->nullable();

            $table->enum('status', ['Pending', 'Disetujui', 'Ditolak'])->default('Pending');
            $table->dateTime('diproses_pada')->nullable();

            // Nullable: baru terisi setelah admin memproses pengajuan.
            $table->text('alasan_penolakan')->nullable();
            $table->string('bukti_transfer_path', 255)->nullable();

            $table->timestamps();

            $table->foreign('karyawan_id', 'fk_pengajuan_reimbursement_karyawan1')
                ->references('id')->on('karyawan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_reimbursement');
    }
};