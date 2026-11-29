<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawan', function (Blueprint $table): void {
            $table->string('pas_foto_path', 255)->nullable()->change();
            $table->string('kk_path', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Kolom NOT NULL tidak bisa menampung NULL, jadi isi string kosong dulu.
        DB::table('karyawan')->whereNull('pas_foto_path')->update(['pas_foto_path' => '']);
        DB::table('karyawan')->whereNull('kk_path')->update(['kk_path' => '']);

        Schema::table('karyawan', function (Blueprint $table): void {
            $table->string('pas_foto_path', 255)->nullable(false)->change();
            $table->string('kk_path', 255)->nullable(false)->change();
        });
    }
};