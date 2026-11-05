<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan', function (Blueprint $table) {
            $table->integer('id', autoIncrement: true)->primary();

            $table->integer('users_id')->unique();

            $table->enum('jk_karyawan', ['L', 'P']);
            $table->string('jabatan', 50);

            $table->string('pas_foto_path', 255);
            $table->string('ktp_path', 255);
            $table->string('kk_path', 255);

            $table->timestamps();

            $table->foreign('users_id', 'fk_karyawan_users')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan');
    }
};
