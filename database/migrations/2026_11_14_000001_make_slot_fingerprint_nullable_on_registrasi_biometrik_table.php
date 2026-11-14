<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrasi_biometrik', function (Blueprint $table): void {
            $table->unsignedSmallInteger('slot_fingerprint')->nullable()->change();
        });

        $this->releaseSlotsOfDeletedEmployees();
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Slot yang sudah dilepas tidak dapat dikembalikan lewat rollback migration.'
        );
    }

    /**
     * Karyawan yang sudah terhapus sebelum perubahan ini masih memegang slotnya.
     */
    private function releaseSlotsOfDeletedEmployees(): void
    {
        $registrationIds = DB::table('registrasi_biometrik')
            ->whereIn(
                'karyawan_id',
                DB::table('karyawan')->whereNotNull('deleted_at')->select('id')
            )
            ->whereNotNull('slot_fingerprint')
            ->pluck('id');

        if ($registrationIds->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($registrationIds): void {
            DB::table('data_biometrik')
                ->whereIn('registrasi_biometrik_id', $registrationIds)
                ->delete();

            DB::table('registrasi_biometrik')
                ->whereIn('id', $registrationIds)
                ->update([
                    'slot_fingerprint' => null,
                    'updated_at' => now(),
                ]);
        });
    }
};