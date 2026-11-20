<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_kerja', function (Blueprint $table): void {
            // Nilainya mengikuti users.role. Jadwal yang sudah ada tetap untuk karyawan.
            $table->string('peruntukan', 10)->default('karyawan')->after('is_default');
            $table->index('peruntukan', 'idx_jadwal_kerja_peruntukan');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_kerja', function (Blueprint $table): void {
            $table->dropIndex('idx_jadwal_kerja_peruntukan');
            $table->dropColumn('peruntukan');
        });
    }
};