<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_SOURCES = ['Mobile-Gps', 'Iot-Fingerprint'];

    public function up(): void
    {
        Schema::table('log_presensi', function (Blueprint $table) {
            $table->enum('sumber_presensi', [...self::LEGACY_SOURCES, 'Website'])->change();
        });
    }

    public function down(): void
    {
        // log_presensi adalah catatan asli yang tidak boleh dihapus, jadi
        // rollback ditolak selama masih ada log dari website.
        if (DB::table('log_presensi')->where('sumber_presensi', 'Website')->exists()) {
            throw new RuntimeException(
                "Rollback dibatalkan: log_presensi masih memuat sumber 'Website'."
            );
        }

        Schema::table('log_presensi', function (Blueprint $table) {
            $table->enum('sumber_presensi', self::LEGACY_SOURCES)->change();
        });
    }
};