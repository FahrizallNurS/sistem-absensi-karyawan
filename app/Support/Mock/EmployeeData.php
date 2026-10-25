<?php

namespace App\Support\Mock;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class EmployeeData
{
    private const SESSION_KEY = 'mock_employees';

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

    private const FEMALE_NAMES = [
        'Siti Rahmawati',
        'Anita Wijaya',
        'Nisa Fajar',
        'Ayu Lestari',
        'Mila Savitri',
        'Rani Maharani',
        'Nabila Putri',
        'Cindy Lestari',
        'Maya Anggraini',
        'Dewi Kartika',
        'Putri Amalia',
        'Intan Permata',
        'Salsa Oktaviani',
        'Tiara Kusuma',
        'Indah Puspita',
        'Fitri Handayani',
        'Nadya Azzahra',
        'Rika Melati',
        'Vina Maharani',
        'Hana Rahma',
        'Lia Anggraini',
    ];

    public static function all(): array
    {
        $employees = [];
        $total = count(self::RECORDS);
        $latestDate = CarbonImmutable::parse('2026-10-22');

        $overrides = session()->get(self::SESSION_KEY, []);

        foreach (self::RECORDS as $index => $record) {
            [$name, $position, $status] = $record;

            $id = $total - $index;

            $employee = [
                'id' => $id,
                'employee_code' => sprintf('EMP-%03d', $id),
                'name' => $name,
                'position' => $position,
                'email' => Str::slug($name, '.') . '@example.test',
                'status' => $status,
                'role' => 'Karyawan',

                'address' => sprintf(
                    'Jl. Contoh No. %d, Kota Yogyakarta (Data Simulasi)',
                    $id
                ),

                'gender' => in_array(
                    $name,
                    self::FEMALE_NAMES,
                    true
                ) ? 'Perempuan' : 'Laki-laki',

                'phone' => sprintf('08XX-XXXX-%04d', $id),

                'registered_at' => $latestDate
                    ->subDays($index)
                    ->toDateString(),

                'documents' => [
                    'pasfoto' => true,
                    'ktp' => true,
                    'kk' => true,
                ],

                'document_names' => [],
            ];

            // Timpa field yang diedit selama session aktif.
            $employees[] = array_replace(
                $employee,
                $overrides[$id] ?? []
            );
        }

        return $employees;
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $employee) {
            if ($employee['id'] === $id) {
                return $employee;
            }
        }

        return null;
    }

    public static function update(
        int $id,
        array $data
    ): void {
        if (self::find($id) === null) {
            abort(404);
        }

        // Hanya field yang diperbolehkan.
        $allowed = [
            'name',
            'address',
            'gender',
            'phone',
            'position',
            'email',
            'document_names',
        ];

        $changes = array_intersect_key(
            $data,
            array_flip($allowed)
        );

        $overrides = session()->get(self::SESSION_KEY, []);

        $overrides[$id] = array_replace(
            $overrides[$id] ?? [],
            $changes
        );

        session()->put(self::SESSION_KEY, $overrides);
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $normalized = mb_strtolower(trim($email));

        foreach (self::all() as $employee) {
            if (
                $employee['id'] !== $exceptId
                && mb_strtolower($employee['email']) === $normalized
            ) {
                return true;
            }
        }

        return false;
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
