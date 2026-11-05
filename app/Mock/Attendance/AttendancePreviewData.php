<?php

namespace App\Mock\Attendance;

use App\Mock\EmployeeData;
use App\Models\LokasiKantor;

final class AttendancePreviewData
{
    // Presensi simulasi, menggunakan ID dari EmployeeData sebagai identitas tunggal.
    private const ENTRIES = [
        ['employee_id' => 50, 'check_in' => '08.02', 'check_out' => '17.05'],
        ['employee_id' => 49, 'check_in' => '08.15', 'check_out' => '17.12'],
        ['employee_id' => 43, 'check_in' => '07.50', 'check_out' => null],
        ['employee_id' => 42, 'check_in' => null, 'check_out' => null],
        ['employee_id' => 41, 'check_in' => '13.10', 'check_out' => '16.40'],
    ];

    public static function location(): array
    {
        $active = LokasiKantor::active()->first();

        return $active === null
            ? []
            : ['name' => $active->nama_kantor, 'is_active' => true];
    }

    public static function dateLabel(): string
    {
        return '20 Oktober 2026';
    }

    public static function historyPeriodLabel(): string
    {
        return '1 Okt 2026 – 21 Okt 2026';
    }

    public static function rows(): array
    {
        $employees = array_column(EmployeeData::all(), null, 'id');
        $rows = [];

        foreach (self::ENTRIES as $entry) {
            $employee = $employees[$entry['employee_id']] ?? null;

            if ($employee === null) {
                continue;
            }

            $rows[] = [
                'id' => $employee['id'],
                'employee_code' => $employee['employee_code'],
                'name' => $employee['name'],
                'position' => $employee['position'],
                'account_status' => $employee['status'] === 'aktif' ? 'active' : 'inactive',
                'check_in' => $entry['check_in'],
                'check_out' => $entry['check_out'],
                'status' => self::recordStatus($entry),
            ];
        }

        return $rows;
    }

    public static function findEmployee(string $id): ?array
    {
        if (! ctype_digit($id)) {
            return null;
        }

        foreach (self::rows() as $employee) {
            if ($employee['id'] === (int) $id) {
                return $employee;
            }
        }

        return null;
    }

    public static function history(string $employeeId): array
    {
        $employee = self::findEmployee($employeeId);

        if ($employee === null) {
            return [];
        }

        $latest = [
            'date' => '20 Okt 2026',
            'check_in' => $employee['check_in'],
            'check_out' => $employee['check_out'],
            'status' => $employee['status'],
        ];

        // Riwayat tambahan khusus satu karyawan untuk simulasi pagination.
        if ($employee['id'] !== 49) {
            return [$latest];
        }

        return [
            $latest,
            ['date' => '19 Okt 2026', 'check_in' => null, 'check_out' => null, 'status' => 'unrecorded'],
            ['date' => '17 Okt 2026', 'check_in' => '08.03', 'check_out' => null, 'status' => 'missing_checkout'],
            ['date' => '16 Okt 2026', 'check_in' => '08.10', 'check_out' => '17.05', 'status' => 'complete'],
            ['date' => '15 Okt 2026', 'check_in' => '08.05', 'check_out' => '17.02', 'status' => 'complete'],
        ];
    }

    private static function recordStatus(array $record): string
    {
        if ($record['check_in'] === null) {
            return 'unrecorded';
        }

        return $record['check_out'] === null
            ? 'missing_checkout'
            : 'complete';
    }
}
