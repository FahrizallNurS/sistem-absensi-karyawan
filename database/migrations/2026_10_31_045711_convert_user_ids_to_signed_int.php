<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MAX_SIGNED_INT = 2147483647;

    public function up(): void
    {
        $this->assertMysql();
        $this->assertNoUserForeignKeys();

        // Existing records AND the next AUTO_INCREMENT must fit INT signed.
        if (
            DB::table('users')->where('id', '>', self::MAX_SIGNED_INT)->exists()
            || DB::table('sessions')->where('user_id', '>', self::MAX_SIGNED_INT)->exists()
        ) {
            throw new RuntimeException('Ada ID pengguna/session di luar rentang INT signed.');
        }

        $nextId = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'users')
            ->value('AUTO_INCREMENT');

        if ($nextId !== null && (int) $nextId > self::MAX_SIGNED_INT) {
            throw new RuntimeException('AUTO_INCREMENT users melebihi batas INT signed.');
        }

        // MySQL DDL is not transactional. Each step is safe to re-run
        // if the previous statement succeeded but the next one failed.
        $usersIdType = $this->columnType('users', 'id');
        if ($this->isUnsignedBigInt($usersIdType)) {
            DB::statement('ALTER TABLE `users` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT');
        } elseif (! $this->isSignedInt($usersIdType)) {
            throw new RuntimeException("Tipe users.id tidak dikenali: {$usersIdType}");
        }

        $sessionUserIdType = $this->columnType('sessions', 'user_id');
        if ($this->isUnsignedBigInt($sessionUserIdType)) {
            DB::statement('ALTER TABLE `sessions` MODIFY COLUMN `user_id` INT NULL');
        } elseif (! $this->isSignedInt($sessionUserIdType)) {
            throw new RuntimeException("Tipe sessions.user_id tidak dikenali: {$sessionUserIdType}");
        }
    }

    public function down(): void
    {
        $this->assertMysql();
        $this->assertNoUserForeignKeys();

        // Restore original Laravel types without deleting any rows.
        if ($this->isSignedInt($this->columnType('sessions', 'user_id'))) {
            DB::statement('ALTER TABLE `sessions` MODIFY COLUMN `user_id` BIGINT UNSIGNED NULL');
        }

        if ($this->isSignedInt($this->columnType('users', 'id'))) {
            DB::statement('ALTER TABLE `users` MODIFY COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        }
    }

    private function isUnsignedBigInt(string $type): bool
    {
        return (bool) preg_match('/^bigint(\(\d+\))?\s+unsigned$/', trim($type));
    }

    private function isSignedInt(string $type): bool
    {
        return (bool) preg_match('/^int(\(\d+\))?$/', trim($type));
    }

    private function assertMysql(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration ini hanya mendukung MySQL.');
        }
    }

    private function assertNoUserForeignKeys(): void
    {
        $hasFk = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('REFERENCED_TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->where('REFERENCED_TABLE_NAME', 'users')
            ->where('REFERENCED_COLUMN_NAME', 'id')
            ->exists();

        if ($hasFk) {
            throw new RuntimeException('Ada foreign key ke users.id. Audit relasi sebelum mengubah tipe ID.');
        }
    }

    private function columnType(string $table, string $column): string
    {
        $type = DB::table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->value('COLUMN_TYPE');

        if (! is_string($type)) {
            throw new RuntimeException("Kolom {$table}.{$column} tidak ditemukan.");
        }

        return strtolower($type);
    }
};