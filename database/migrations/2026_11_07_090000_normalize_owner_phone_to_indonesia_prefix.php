<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'owner')
            ->whereNotNull('no_hp')
            ->orderBy('id')
            ->get(['id', 'no_hp'])
            ->each(function (object $user): void {
                $digits = preg_replace('/\D+/', '', (string) $user->no_hp);

                if (! preg_match('/^08[0-9]{7,12}$/', $digits)) {
                    return;
                }

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['no_hp' => '+62' . substr($digits, 1)]);
            });
    }

    public function down(): void
    {
        // Keep canonical Indonesian phone numbers in place on rollback.
    }
};
