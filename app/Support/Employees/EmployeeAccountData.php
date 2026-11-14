<?php

namespace App\Support\Employees;

/**
 * Data minimal untuk membuat satu akun yang sekaligus tercatat sebagai karyawan.
 * Dipakai bersama oleh pendaftaran karyawan dan pembuatan Admin.
 */
final readonly class EmployeeAccountData
{
    public function __construct(
        public string $role,
        public string $name,
        public string $email,
        public string $password,
        /** Kode di database (karyawan.jk_karyawan): L atau P. */
        public string $gender,
        public string $position,
        /** Tanpa awalan 0 atau +62. */
        public ?string $phone = null,
        public ?string $address = null,
    ) {}
}