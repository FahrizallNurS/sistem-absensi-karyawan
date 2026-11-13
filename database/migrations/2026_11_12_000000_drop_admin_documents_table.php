<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_documents') && Schema::hasTable('karyawan')) {
            foreach (DB::table('admin_documents')->get() as $document) {
                $employee = DB::table('karyawan')->where('users_id', $document->user_id)->first();

                if ($employee === null) {
                    continue;
                }

                $updates = [];

                foreach (['pas_foto_path', 'ktp_path', 'kk_path'] as $field) {
                    if (empty($employee->{$field}) && ! empty($document->{$field})) {
                        $updates[$field] = $document->{$field};
                    }
                }

                if ($updates !== []) {
                    DB::table('karyawan')->where('id', $employee->id)->update($updates);
                }
            }
        }

        Schema::dropIfExists('admin_documents');
    }

    public function down(): void
    {
        // Admin document paths live on the related karyawan record.
    }
};
