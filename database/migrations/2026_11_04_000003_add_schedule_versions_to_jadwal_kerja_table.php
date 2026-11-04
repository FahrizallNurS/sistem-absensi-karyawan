<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_kerja', function (Blueprint $table) {
            $table->integer('induk_jadwal_id')->nullable()->after('id');
            $table->date('berlaku_mulai')->nullable()->after('is_active');

            $table->index(['induk_jadwal_id', 'berlaku_mulai'], 'idx_jadwal_kerja_versi');
            $table->foreign('induk_jadwal_id', 'fk_jadwal_kerja_induk')
                ->references('id')
                ->on('jadwal_kerja')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_kerja', function (Blueprint $table) {
            $table->dropForeign('fk_jadwal_kerja_induk');
            $table->dropIndex('idx_jadwal_kerja_versi');
            $table->dropColumn(['induk_jadwal_id', 'berlaku_mulai']);
        });
    }
};
