<?php

namespace App\Services\Employees;

use App\Models\Karyawan;
use App\Models\RegistrasiBiometrik;
use App\Models\User;
use App\Support\Employees\EmployeeAccountData;

/**
 * Satu-satunya tempat yang membuat rangkaian record akun + karyawan + biometrik.
 * Pemanggil bertanggung jawab atas transaksi dan penyimpanan file.
 */
final class EmployeeRecordFactory
{
    private const PHONE_PREFIX = '+62';

    public function createUser(EmployeeAccountData $data): User
    {
        $user = new User();

        $user->nama = trim($data->name);
        $user->email = mb_strtolower(trim($data->email));
        $user->password = $data->password; // cast "hashed" pada model User
        $user->role = $data->role;
        $user->is_active = true;
        $user->no_hp = $this->nullIfBlank($data->phone, self::PHONE_PREFIX);
        $user->alamat = $this->nullIfBlank($data->address);

        $user->save();

        return $user;
    }

    /** @param array{pas_foto_path: ?string, ktp_path: string, kk_path: ?string} $documentPaths */
    public function createKaryawan(User $user, EmployeeAccountData $data, array $documentPaths): Karyawan
    {
        return $user->karyawan()->create([
            'jk_karyawan' => $data->gender,
            'jabatan' => $data->position,
            ...$documentPaths,
        ]);
    }

    public function createBiometrik(Karyawan $karyawan, int $slot): RegistrasiBiometrik
    {
        return $karyawan->registrasiBiometrik()->create([
            'slot_fingerprint' => $slot,
            'status' => RegistrasiBiometrik::STATUS_PENDING,
        ]);
    }

    private function nullIfBlank(?string $value, string $prefix = ''): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $prefix.$value;
    }
}