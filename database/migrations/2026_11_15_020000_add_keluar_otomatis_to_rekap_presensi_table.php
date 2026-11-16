<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekap_presensi', function (Blueprint $table) {
            // true bila waktu_keluar diisi sistem dari jam pulang jadwal (tap pulang terlewat).
            $table->boolean('keluar_otomatis')->default(false)->after('waktu_keluar');
        });
    }

    public function down(): void
    {
        Schema::table('rekap_presensi', function (Blueprint $table) {
            $table->dropColumn('keluar_otomatis');
        });
    }
};