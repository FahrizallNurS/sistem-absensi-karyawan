<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_STATUSES = ['Hadir', 'Tidak-Hadir', 'Izin', 'Cuti'];

    public function up(): void
    {
        Schema::table('rekap_presensi', function (Blueprint $table) {
            $table->enum('status_kehadiran', [...self::LEGACY_STATUSES, 'Libur'])->change();
        });
    }

    public function down(): void
    {
        // 'Libur' tidak ada di enum lama. Barisnya dihapus dulu agar kolom bisa
        // dikembalikan; data asli tetap ada di log_presensi.
        DB::table('rekap_presensi')->where('status_kehadiran', 'Libur')->delete();

        Schema::table('rekap_presensi', function (Blueprint $table) {
            $table->enum('status_kehadiran', self::LEGACY_STATUSES)->change();
        });
    }
};