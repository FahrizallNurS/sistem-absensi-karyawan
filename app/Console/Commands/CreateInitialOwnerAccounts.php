<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateInitialOwnerAccounts extends Command
{
    protected $signature = 'owner:create-initial-accounts';

    protected $description = 'Membuat maksimal dua akun Owner awal';

    public function handle(): int
    {
        $ownerCount = User::withTrashed()
            ->where('role', 'owner')
            ->count();

        if ($ownerCount >= 2) {
            $this->error('Batas dua akun Owner sudah terpenuhi.');
            return self::FAILURE;
        }

        if ($ownerCount > 0) {
            $this->info("Sudah ada {$ownerCount} akun Owner.");
        }

        while ($ownerCount < 2) {
            $number = $ownerCount + 1;

            $this->newLine();
            $this->info("Pendaftaran Owner {$number} dari 2");

            $name = trim((string) $this->ask('Nama Owner'));

            if ($name === '' || mb_strlen($name) > 100) {
                $this->error('Nama wajib diisi dan maksimal 100 karakter.');
                return self::FAILURE;
            }

            $email = Str::lower(trim((string) $this->ask('Email Owner')));

            if (
                ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || mb_strlen($email) > 100
            ) {
                $this->error('Format email tidak valid atau terlalu panjang.');
                return self::FAILURE;
            }

            if (User::withTrashed()->where('email', $email)->exists()) {
                $this->error('Email sudah digunakan akun lain.');
                return self::FAILURE;
            }

            $password = $this->secret('Password Owner (minimal 8 karakter)');
            $confirmation = $this->secret('Ulangi password Owner');

            if (
                ! is_string($password)
                || strlen($password) < 8
                || $password !== $confirmation
            ) {
                $this->error('Password tidak valid atau konfirmasi tidak cocok.');
                return self::FAILURE;
            }

            DB::transaction(function () use ($name, $email, $password): void {
                $owner = new User();

                $owner->nama = $name;
                $owner->email = $email;
                $owner->password = $password;
                $owner->role = 'owner';
                $owner->is_active = true;

                $owner->save();
            });

            $ownerCount++;

            $this->info("Owner {$number} berhasil dibuat.");
        }

        $this->newLine();
        $this->info('Kedua akun Owner berhasil disiapkan.');

        return self::SUCCESS;
    }
}
