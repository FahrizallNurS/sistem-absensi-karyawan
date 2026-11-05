<?php

namespace Tests\Unit\Models;

use App\Models\Karyawan;
use PHPUnit\Framework\TestCase;

final class KaryawanEmployeeCodeTest extends TestCase
{
    public function test_employee_code_is_derived_from_karyawan_id(): void
    {
        $employee = new Karyawan;

        $employee->id = 7;
        $this->assertSame('EMP-007', $employee->employee_code);

        $employee->id = 42;
        $this->assertSame('EMP-042', $employee->employee_code);

        $employee->id = 1000;
        $this->assertSame('EMP-1000', $employee->employee_code);
    }
}
