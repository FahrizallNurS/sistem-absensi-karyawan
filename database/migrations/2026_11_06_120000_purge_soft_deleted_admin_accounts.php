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
            $table->integer('users_id')->nullable()->change();
        });

        $deletedAdminIds = DB::table('users')
            ->where('role', 'admin')
            ->whereNotNull('deleted_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($deletedAdminIds as $adminId) {
            DB::transaction(function () use ($adminId): void {
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', 'App\\Models\\User')
                    ->where('tokenable_id', $adminId)
                    ->delete();

                $employeeIds = DB::table('karyawan')
                    ->where('users_id', $adminId)
                    ->pluck('id');

                if ($employeeIds->isNotEmpty()) {
                    $now = now();

                    DB::table('karyawan')
                        ->whereIn('id', $employeeIds)
                        ->whereNull('deleted_at')
                        ->update([
                            'deleted_at' => $now,
                            'updated_at' => $now,
                        ]);

                    DB::table('karyawan')
                        ->whereIn('id', $employeeIds)
                        ->update([
                            'users_id' => null,
                            'updated_at' => $now,
                        ]);
                }

                DB::table('users')
                    ->where('id', $adminId)
                    ->where('role', 'admin')
                    ->whereNotNull('deleted_at')
                    ->delete();
            });
        }
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Akun Admin yang dihapus permanen tidak dapat dipulihkan lewat rollback migration.'
        );
    }
};
