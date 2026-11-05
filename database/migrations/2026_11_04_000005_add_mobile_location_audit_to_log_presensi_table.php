<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_presensi', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('lokasi_kantor_id');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->decimal('akurasi_meter', 8, 2)->nullable()->after('longitude');
            $table->decimal('jarak_meter', 10, 2)->nullable()->after('akurasi_meter');

            $table->string('kantor_nama', 100)->nullable()->after('jarak_meter');
            $table->decimal('kantor_latitude', 10, 7)->nullable()->after('kantor_nama');
            $table->decimal('kantor_longitude', 10, 7)->nullable()->after('kantor_latitude');
            $table->unsignedSmallInteger('kantor_radius_meter')->nullable()->after('kantor_longitude');
        });
    }

    public function down(): void
    {
        Schema::table('log_presensi', function (Blueprint $table) {
            $table->dropColumn([
                'latitude',
                'longitude',
                'akurasi_meter',
                'jarak_meter',
                'kantor_nama',
                'kantor_latitude',
                'kantor_longitude',
                'kantor_radius_meter',
            ]);
        });
    }
};
