<?php

namespace App\Support\Mock;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class EmployeeData
{
    // Data tetap supaya hasilnya konsisten setiap refresh.
    // Format: [nama, jabatan, status].
    private const RECORDS = [
        ['James Hetfield', 'Project Manager', 'aktif'],
        ['Dave Mustaine', 'Fullstack Developer', 'aktif'],
        ['Ozzy Osbourne', 'UI Designer', 'nonaktif'],
        ['Axl Rose', 'Admin', 'aktif'],
        ['Farid Stevy', 'Quality Assurance', 'aktif'],
        ['Jiwe Gallagher', 'IT Support', 'aktif'],

        ['Budi Santoso', 'Engineering - Full-stack Lead', 'aktif'],
        ['Siti Rahmawati', 'Marketing - Brand Specialist', 'aktif'],
        ['Dimas Pratama', 'Operations - System Support', 'aktif'],
        ['Anita Wijaya', 'Finance - Payroll Specialist', 'aktif'],
        ['Eko Prasetyo', 'HR & GA - People Ops', 'aktif'],
        ['Nisa Fajar', 'IT - Technical Support', 'aktif'],
        ['Rangga Putra', 'Administration - Staff', 'aktif'],
        ['Ayu Lestari', 'Finance - Accounting', 'aktif'],
        ['Farhan Aditya', 'Operations - Supervisor', 'aktif'],
        ['Andra Kurnia', 'Marketing - Staff', 'aktif'],
        ['Mila Savitri', 'HR - Recruitment', 'aktif'],
        ['Yoga Saputra', 'IT - Infrastructure', 'aktif'],

        ['Rani Maharani', 'HR Staff', 'aktif'],
        ['Rizky Nugroho', 'IT Support', 'aktif'],
        ['Nabila Putri', 'Finance Staff', 'aktif'],
        ['Fajar Ramadhan', 'Project Coordinator', 'aktif'],
        ['Cindy Lestari', 'Marketing Staff', 'aktif'],
        ['Arif Setiawan', 'Backend Developer', 'aktif'],
        ['Maya Anggraini', 'Administrative Staff', 'aktif'],
        ['Aditya Saputra', 'Frontend Developer', 'aktif'],
        ['Dewi Kartika', 'Finance Staff', 'aktif'],
        ['Gilang Prakoso', 'Technical Support', 'aktif'],
        ['Putri Amalia', 'HR Staff', 'aktif'],
        ['Bayu Firmansyah', 'UI Designer', 'aktif'],
        ['Intan Permata', 'Marketing Staff', 'aktif'],
        ['Rendra Mahendra', 'IT Infrastructure', 'aktif'],
        ['Salsa Oktaviani', 'Administrative Staff', 'aktif'],
        ['Naufal Hakim', 'Software Engineer', 'aktif'],
        ['Tiara Kusuma', 'Project Administrator', 'aktif'],
        ['Bagas Wicaksono', 'Operations Staff', 'nonaktif'],
        ['Indah Puspita', 'Finance Staff', 'aktif'],
        ['Kevin Pradana', 'System Analyst', 'aktif'],
        ['Fitri Handayani', 'HR Staff', 'aktif'],
        ['Galih Saputra', 'Network Engineer', 'aktif'],
        ['Nadya Azzahra', 'Marketing Staff', 'aktif'],
        ['Yoga Setiaji', 'Quality Assurance', 'aktif'],
        ['Rika Melati', 'Administrative Staff', 'aktif'],
        ['Aldi Kurniawan', 'IT Support', 'aktif'],
        ['Vina Maharani', 'Finance Staff', 'aktif'],
        ['Danang Prasetya', 'Operations Staff', 'aktif'],
        ['Hana Rahma', 'Project Coordinator', 'aktif'],
        ['Reza Pahlevi', 'Backend Developer', 'aktif'],
        ['Lia Anggraini', 'Marketing Staff', 'aktif'],
        ['Yudha Pamungkas', 'System Administrator', 'aktif'],
    ];

    public static function all(): array
    {
        $employees = [];
        $total = count(self::RECORDS);
        $latestDate = CarbonImmutable::parse('2026-10-22');

        foreach (self::RECORDS as $index => $record) {
            [$name, $position, $status] = $record;

            $id = $total - $index;

            $employees[] = [
                'id' => $id,
                'employee_code' => sprintf('EMP-%03d', $id),
                'name' => $name,
                'position' => $position,
                'email' => Str::slug($name, '.') . '@example.test',
                'status' => $status,
                'registered_at' => $latestDate
                    ->subDays($index)
                    ->toDateString(),
            ];
        }

        return $employees;
    }

    public static function activeCount(): int
    {
        return count(array_filter(
            self::all(),
            fn (array $employee): bool =>
                $employee['status'] === 'aktif'
        ));
    }
}