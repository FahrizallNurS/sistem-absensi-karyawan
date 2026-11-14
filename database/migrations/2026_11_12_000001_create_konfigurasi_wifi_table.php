<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya satu baris (id = 1): konfigurasi WiFi aktif milik mesin.
        Schema::create('konfigurasi_wifi', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            // SSID maksimal 32 byte (standar 802.11).
            $table->string('ssid', 32);

            // Dienkripsi di sisi Laravel (cast 'encrypted'). Null = jaringan terbuka.
            $table->text('password_terenkripsi')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi_wifi');
    }
};