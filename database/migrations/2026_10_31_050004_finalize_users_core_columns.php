<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration ini hanya mendukung MySQL.');
        }

        if (
            DB::table('users')->whereNull('nama')->exists()
            || DB::table('users')->where('nama', '')->exists()
            || DB::table('users')->whereNull('is_active')->exists()
        ) {
            throw new RuntimeException('Masih ada nama kosong atau is_active NULL.');
        }

        if (DB::table('users')->whereRaw('CHAR_LENGTH(`email`) > 100')->exists()) {
            throw new RuntimeException('Masih ada email lebih dari 100 karakter.');
        }

        if (DB::table('users')->whereNotIn('role', ['owner', 'admin', 'karyawan'])->exists()) {
            throw new RuntimeException('Ada role di luar owner/admin/karyawan.');
        }

        if (DB::table('users')->whereNotIn('is_active', [0, 1])->exists()) {
            throw new RuntimeException('is_active harus bernilai 0 atau 1.');
        }

        DB::statement(<<<'SQL'
            ALTER TABLE `users`
                MODIFY COLUMN `nama` VARCHAR(100) NOT NULL,
                MODIFY COLUMN `email` VARCHAR(100) NOT NULL,
                MODIFY COLUMN `role` ENUM('owner', 'admin', 'karyawan') NOT NULL DEFAULT 'karyawan',
                MODIFY COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 0
            SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration ini hanya mendukung MySQL.');
        }

        DB::statement(<<<'SQL'
            ALTER TABLE `users`
                MODIFY COLUMN `nama` VARCHAR(100) NULL,
                MODIFY COLUMN `email` VARCHAR(255) NOT NULL,
                MODIFY COLUMN `role` VARCHAR(20) NOT NULL DEFAULT 'karyawan',
                MODIFY COLUMN `is_active` TINYINT(1) NULL DEFAULT NULL
            SQL);
    }
};
