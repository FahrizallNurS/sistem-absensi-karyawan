<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengajuan_reimbursement', function (Blueprint $table) {
            $table->text('catatan_admin')->nullable()->after('bukti_transfer_path');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_reimbursement', function (Blueprint $table) {
            $table->dropColumn('catatan_admin');
        });
    }
};
