<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_biometrik', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            // Satu registrasi = satu template aktif.
            $table->integer('registrasi_biometrik_id')->unique();

            // Template dienkripsi di sisi Laravel (cast 'encrypted') sebelum disimpan.
            $table->text('template_terenkripsi')->nullable();
            $table->string('format_template', 50)->nullable();
            $table->string('model_sensor', 50)->nullable();
            $table->string('versi_firmware', 30)->nullable();
            $table->dateTime('dicadangkan_pada')->nullable();

            $table->timestamps();

            $table->foreign('registrasi_biometrik_id', 'fk_data_biometrik_registrasi_biometrik1')
                ->references('id')->on('registrasi_biometrik')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_biometrik');
    }
};