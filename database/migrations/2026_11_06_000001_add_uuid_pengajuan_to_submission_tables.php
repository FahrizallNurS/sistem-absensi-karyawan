<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'pengajuan_cuti' => 'ux_pengajuan_cuti_uuid_pengajuan',
        'pengajuan_izin' => 'ux_pengajuan_izin_uuid_pengajuan',
        'pengajuan_lembur' => 'ux_pengajuan_lembur_uuid_pengajuan',
        'pengajuan_reimbursement' => 'ux_pengajuan_reimbursement_uuid_pengajuan',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName => $indexName) {
            if (Schema::hasColumn($tableName, 'uuid_pengajuan')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->char('uuid_pengajuan', 36)
                    ->nullable()
                    ->after('karyawan_id');
            });

            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->unique('uuid_pengajuan', $indexName);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName => $indexName) {
            if (! Schema::hasColumn($tableName, 'uuid_pengajuan')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->dropUnique($indexName);
            });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('uuid_pengajuan');
            });
        }
    }
};
