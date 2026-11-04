<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrasi_biometrik', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('karyawan_id')->unique();
            $table->unsignedSmallInteger('slot_fingerprint')->unique();

            $table->string('status', 20)->default('pending');
            $table->dateTime('didaftarkan_pada')->nullable();

            $table->timestamps();

            $table->foreign('karyawan_id', 'fk_registrasi_fingerprint_karyawan1')
                ->references('id')
                ->on('karyawan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrasi_biometrik');
    }
};
