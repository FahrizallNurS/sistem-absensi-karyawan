<?php

namespace App\Http\Resources\Api\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $karyawan = $this->karyawan;
        $jabatan = $karyawan?->jabatan;

        return [
            'id' => $this->id,
            'karyawan_id' => $karyawan?->id,
            'kode_karyawan' => $karyawan?->employeeCode,
            'nama' => $this->nama,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'alamat' => $this->alamat,
            'jabatan' => filled($jabatan) ? $jabatan : null,

            'foto_url' => $this->profil_foto_path
                ? route('api.mobile.me.photo.show', ['v' => $this->updated_at?->timestamp])
                : null,

            'role' => $this->role,
            'is_active' => $this->is_active,
        ];
    }
}