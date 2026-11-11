<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'jenis_kelamin')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('jenis_kelamin', 1)->nullable()->after('nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'jenis_kelamin')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('jenis_kelamin');
            });
        }
    }
};
