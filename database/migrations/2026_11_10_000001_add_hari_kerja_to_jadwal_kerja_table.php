<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_kerja', function (Blueprint $table): void {
            $table->json('hari_kerja')->nullable()->after('toleransi_terlambat');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_kerja', function (Blueprint $table): void {
            $table->dropColumn('hari_kerja');
        });
    }
};
