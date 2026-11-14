<?php

namespace App\Support\Recap;

use App\Models\Karyawan;

final class RecapRow
{
    /**
     * Baris tabel rekap: identitas karyawan + nilai kolom spesifik tab.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function make(Karyawan $employee, array $values): array
    {
        return [
            'id' => $employee->id,
            'name' => $employee->user->nama,
            'employee_code' => $employee->employee_code,
            ...$values,
        ];
    }
}