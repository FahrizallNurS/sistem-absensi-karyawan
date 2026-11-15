<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_perangkat', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();
            $table->integer('users_id');
            $table->string('token', 512);
            $table->enum('platform', ['android', 'ios']);
            $table->string('nama_perangkat', 100)->nullable();
            $table->dateTime('terakhir_dipakai')->nullable();
            $table->timestamps();

            $table->unique('token', 'uq_token_perangkat_token');
            $table->index('users_id', 'idx_token_perangkat_users');

            $table->foreign('users_id', 'fk_token_perangkat_users1')
                ->references('id')->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_perangkat');
    }
};