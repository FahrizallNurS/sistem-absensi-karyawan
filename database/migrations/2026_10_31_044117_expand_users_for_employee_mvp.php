<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan struktur lama masih sesuai sebelum migrasi.
        if (
            ! Schema::hasColumn('users', 'name')
            || ! Schema::hasColumn('users', 'status')
        ) {
            throw new RuntimeException(
                'Struktur lama tabel users tidak sesuai.'
            );
        }

        foreach ([
            'nama',
            'is_active',
            'profil_foto_path',
            'no_hp',
            'alamat',
        ] as $column) {
            if (Schema::hasColumn('users', $column)) {
                throw new RuntimeException(
                    "Kolom {$column} sudah tersedia. Periksa migration."
                );
            }
        }

        // Validasi agar penyelarasan schema final tidak
        // memangkas data yang sudah tersimpan.
        if (
            DB::table('users')
                ->whereRaw('CHAR_LENGTH(`name`) > 100')
                ->exists()
            || DB::table('users')
                ->whereRaw('CHAR_LENGTH(`email`) > 100')
                ->exists()
        ) {
            throw new RuntimeException(
                'Ada nama atau email lebih dari 100 karakter.'
            );
        }

        if (
            DB::table('users')
                ->whereNotIn('status', ['aktif', 'nonaktif'])
                ->exists()
        ) {
            throw new RuntimeException(
                'Ada nilai status akun yang tidak dikenali.'
            );
        }

        // Tambah kolom tanpa menghapus kolom existing.
        Schema::table('users', function (Blueprint $table): void {
            $table->string('nama', 100)
                ->nullable()
                ->after('name');

            $table->boolean('is_active')
                ->nullable()
                ->after('status');

            $table->string('profil_foto_path', 255)
                ->nullable()
                ->after('is_active');

            $table->string('no_hp', 20)
                ->nullable()
                ->after('profil_foto_path');

            $table->string('alamat', 255)
                ->nullable()
                ->after('no_hp');
        });

        // Migrasikan nilai existing tanpa menyentuh password,
        // email, role, atau updated_at.
        DB::table('users')->update([
            'nama' => DB::raw('`name`'),
            'is_active' => DB::raw(
                "CASE WHEN `status` = 'aktif' THEN 1 ELSE 0 END"
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'nama',
                'is_active',
                'profil_foto_path',
                'no_hp',
                'alamat',
            ]);
        });
    }
};
