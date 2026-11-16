<?php

namespace App\Actions\Employees;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateAdminDetails
{
    /** @param array{name: string, gender: string, phone?: string|null, address?: string|null, position: string, email: string} $details */
    public function execute(int $adminId, array $details): void
    {
        DB::transaction(function () use ($adminId, $details): void {
            $admin = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->lockForUpdate()
                ->findOrFail($adminId);

            $employee = $admin->karyawan()->lockForUpdate()->firstOrFail();

            $admin->nama = trim($details['name']);
            $admin->email = mb_strtolower(trim($details['email']));
            $admin->no_hp = filled($details['phone'] ?? null)
                ? '+62'.trim($details['phone'])
                : null;
            $admin->alamat = filled($details['address'] ?? null)
                ? trim($details['address'])
                : null;
            $admin->save();

            $employee->jk_karyawan = $details['gender'] === 'Laki-laki' ? 'L' : 'P';
            $employee->jabatan = trim($details['position']);
            $employee->save();
        });
    }
}
