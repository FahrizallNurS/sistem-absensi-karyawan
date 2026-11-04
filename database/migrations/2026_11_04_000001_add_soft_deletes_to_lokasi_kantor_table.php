<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lokasi_kantor', function (Blueprint $table): void {
            $table->softDeletes();

            // Lokasi baru tidak boleh langsung aktif: hanya satu lokasi
            // yang boleh aktif dan itu diatur lewat LokasiKantor::activate().
            $table->boolean('is_active')->default(false)->change();
        });

        $activeId = DB::table('lokasi_kantor')
            ->where('is_active', true)
            ->min('id');

        if ($activeId !== null) {
            DB::table('lokasi_kantor')
                ->where('is_active', true)
                ->where('id', '!=', $activeId)
                ->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('lokasi_kantor', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->change();
        });

        Schema::table('lokasi_kantor', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
