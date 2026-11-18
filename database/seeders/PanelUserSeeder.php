<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Dasar seeder akun panel (admin, owner). Subclass cukup menyebut role,
 * nama bawaan, dan (opsional) batas jumlah akun untuk role tersebut.
 */
abstract class PanelUserSeeder extends Seeder
{
    /** Salah satu konstanta User::ROLE_*. */
    abstract protected function role(): string;

    /** Nama bawaan bila prompt nama dikosongkan. */
    abstract protected function defaultName(): string;

    /** Batas jumlah akun role ini (termasuk yang soft-deleted); null = tanpa batas. */
    protected function accountLimit(): ?int
    {
        return null;
    }

    public function run(): void
    {
        $this->ensureLocalEnvironment();

        $label = ucfirst($this->role());

        $name = trim((string) $this->command->ask("Nama {$label}", $this->defaultName()));
        $email = Str::lower(trim((string) $this->command->ask("Email {$label}")));
        $password = $this->command->secret("Password {$label}");

        $this->validateInput($name, $email, $password);

        $account = User::withTrashed()->firstOrNew(['email' => $email]);

        $this->assertCanSave($account);

        $account->nama = $name;
        $account->email = $email;
        $account->password = $password;
        $account->role = $this->role();
        $account->is_active = true;

        $account->save();

        $this->command->info("Akun {$label} berhasil disimpan.");
    }

    private function ensureLocalEnvironment(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                class_basename(static::class).' hanya boleh dijalankan di environment local.'
            );
        }
    }

    private function validateInput(string $name, string $email, mixed $password): void
    {
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Nama wajib diisi dan maksimal 100 karakter.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            throw new InvalidArgumentException('Format email tidak valid atau lebih dari 100 karakter.');
        }

        if (! is_string($password) || strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }
    }

    private function assertCanSave(User $account): void
    {
        if ($account->trashed()) {
            throw new RuntimeException('Email dipakai akun yang sudah dihapus.');
        }

        if ($account->exists) {
            // Memperbarui akun lama boleh, tetapi role-nya tidak boleh diubah diam-diam.
            if ($account->role !== $this->role()) {
                throw new RuntimeException(
                    "Email sudah dipakai akun dengan role {$account->role}."
                );
            }

            return;
        }

        $limit = $this->accountLimit();

        if (
            $limit !== null
            && User::withTrashed()->where('role', $this->role())->count() >= $limit
        ) {
            throw new RuntimeException(
                "Batas {$limit} akun {$this->role()} sudah terpenuhi."
            );
        }
    }
}