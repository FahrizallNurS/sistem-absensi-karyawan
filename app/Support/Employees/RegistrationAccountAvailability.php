<?php

namespace App\Support\Employees;

use App\Mock\EmployeeData;

/** Pengganti sumber pemeriksaan email ketika database sudah tersedia. */
final class RegistrationAccountAvailability
{
    public function emailTaken(string $email): bool
    {
        return EmployeeData::emailExists($email);
    }
}
