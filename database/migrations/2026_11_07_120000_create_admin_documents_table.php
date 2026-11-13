<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin documents are stored on the related karyawan row.
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_documents');
    }
};
