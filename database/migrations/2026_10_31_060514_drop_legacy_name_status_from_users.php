<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration ini hanya mendukung MySQL.');
        }

        foreach (['name', 'status', 'nama', 'is_active'] as $column) {
            if (! Schema::hasColumn('users', $column)) {
                throw new RuntimeException("Kolom users.{$column} tidak ditemukan.");
            }
        }

        // Jangan menghapus fallback lama sebelum nilai baru lengkap.
        if (DB::table('users')
            ->whereNull('nama')
            ->orWhereRaw("TRIM(`nama`) = ''")
            ->orWhereNull('is_active')
            ->exists()) {
            throw new RuntimeException('Masih ada nama kosong atau is_active NULL.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['name', 'status']);
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration ini hanya mendukung MySQL.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('name', 255)->nullable();
            $table->string('status', 20)->nullable()->default('nonaktif');
        });

        DB::table('users')->update([
            'name' => DB::raw('`nama`'),
            'status' => DB::raw("IF(`is_active` = 1, 'aktif', 'nonaktif')"),
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('name', 255)->change();
            $table->string('status', 20)->default('nonaktif')->change();
        });
    }
};
