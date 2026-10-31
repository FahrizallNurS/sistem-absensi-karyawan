<?php

namespace App\Mock;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Repository simulasi. Semua perubahan disimpan di session browser.
 * Saat backend aktif, ganti sumber data ini tanpa mengubah Blade.
 */
final class WorkScheduleData
{
    private const SESSION_KEY = 'presensi.mock.work_schedules';
    public const DEFAULT_ID = 1;
    public const MAX_GRACE_MINUTES = 120;

    private static function today(): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->toDateString();
    }

    public static function tomorrow(): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->addDay()->toDateString();
    }

    private static function initialState(): array
    {
        $members = [];

        foreach (EmployeeData::all() as $employee) {
            if (in_array($employee['name'], ['Anita Wijaya', 'Budi Santoso'], true)) {
                $members[$employee['id']] = 2;
            }
        }

        return [
            'next_id' => 3,
            'schedules' => [
                1 => [
                    'id' => 1,
                    'name' => 'Jam Kerja Default',
                    'start' => '08:00',
                    'end' => '17:00',
                    'is_default' => true,
                    'grace_minutes' => null, // Menunggu konfigurasi Owner.
                    'pending_hours' => null,
                ],
                2 => [
                    'id' => 2,
                    'name' => 'Jam Kerja B',
                    'start' => '10:00',
                    'end' => '17:00',
                    'is_default' => false,
                    'grace_minutes' => 0,
                    'pending_hours' => null,
                ],
            ],
            'assignments' => $members,
            'pending_assignments' => [],
        ];
    }

    private static function state(): array
    {
        $state = session()->get(self::SESSION_KEY);
        if ($state === null) {
            $state = self::initialState();
        }
        $today = self::today();
        $changed = false;

        foreach ($state['schedules'] as &$schedule) {
            // Kompatibilitas dengan data simulasi yang sudah ada dalam session.
            if (! array_key_exists('grace_minutes', $schedule)) {
                $schedule['grace_minutes'] = $schedule['is_default'] ? null : 0;
                $changed = true;
            }

            $pending = $schedule['pending_hours'];

            if ($pending !== null && $pending['effective_on'] <= $today) {
                $schedule['start'] = $pending['start'];
                $schedule['end'] = $pending['end'];
                $schedule['grace_minutes'] = $pending['grace_minutes'] ?? $schedule['grace_minutes'];
                $schedule['pending_hours'] = null;
                $changed = true;
            }
        }
        unset($schedule);

        foreach ($state['pending_assignments'] as $employeeId => $pending) {
            if ($pending['effective_on'] <= $today) {
                $state['assignments'][$employeeId] = $pending['schedule_id'];
                unset($state['pending_assignments'][$employeeId]);
                $changed = true;
            }
        }

        if ($changed) {
            self::put($state);
        }

        return $state;
    }

    private static function put(array $state): void
    {
        session()->put(self::SESSION_KEY, $state);
    }

    public static function all(): array
    {
        return array_values(self::state()['schedules']);
    }

    public static function find(int $id): ?array
    {
        return self::state()['schedules'][$id] ?? null;
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        foreach (self::all() as $schedule) {
            if ($schedule['id'] !== $exceptId && Str::lower(trim($schedule['name'])) === Str::lower(trim($name))) {
                return true;
            }
        }

        return false;
    }

    /** Proyeksi assignment efektif besok, termasuk perubahan belum berlaku. */
    private static function assignedScheduleId(array $state, int $employeeId, bool $tomorrow): int
    {
        if ($tomorrow && isset($state['pending_assignments'][$employeeId])) {
            return $state['pending_assignments'][$employeeId]['schedule_id'];
        }

        return $state['assignments'][$employeeId] ?? self::DEFAULT_ID;
    }

    public static function members(int $scheduleId, bool $tomorrow = true): array
    {
        $state = self::state();
        $ids = [];

        foreach (EmployeeData::all() as $employee) {
            if (self::assignedScheduleId($state, $employee['id'], $tomorrow) === $scheduleId) {
                $ids[] = $employee['id'];
            }
        }

        return $ids;
    }

    public static function schedulesWithCounts(): array
    {
        $state = self::state();
        $counts = [];

        foreach (EmployeeData::all() as $employee) {
            $id = self::assignedScheduleId($state, $employee['id'], true);
            $counts[$id] = ($counts[$id] ?? 0) + 1;
        }

        return array_map(function (array $schedule) use ($counts): array {
            return array_merge($schedule, [
                'member_count' => $counts[$schedule['id']] ?? 0,
            ]);
        }, array_values($state['schedules']));
    }

    public static function employeeRows(): array
    {
        $state = self::state();
        $rows = [];

        foreach (EmployeeData::all() as $employee) {
            $todayId = self::assignedScheduleId($state, $employee['id'], false);
            $tomorrowId = self::assignedScheduleId($state, $employee['id'], true);

            $rows[] = array_merge($employee, [
                'schedule_today' => $state['schedules'][$todayId],
                'schedule_tomorrow' => $state['schedules'][$tomorrowId],
                'changes_tomorrow' => $todayId !== $tomorrowId
                    || $state['schedules'][$tomorrowId]['pending_hours'] !== null,
            ]);
        }

        return $rows;
    }

    /** Simpan satu perubahan jadwal beserta assignment atomik di session. */
    public static function save(?int $id, array $details, array $employeeIds): int
    {
        $state = self::state();
        $employeeIds = array_values(array_unique(array_map('intval', $employeeIds)));
        $effectiveOn = self::tomorrow();
        $graceMinutes = (int) $details['grace_minutes'];

        if ($id === null) {
            $id = $state['next_id']++;
            $state['schedules'][$id] = [
                'id' => $id,
                'name' => $details['name'],
                'start' => $details['start'],
                'end' => $details['end'],
                'is_default' => false,
                'grace_minutes' => $graceMinutes,
                'pending_hours' => null,
            ];
        } else {
            $existing = $state['schedules'][$id] ?? null;

            if ($existing === null || $existing['is_default']) {
                throw new InvalidArgumentException('Jadwal ini tidak dapat diubah.');
            }

            $state['schedules'][$id]['name'] = $details['name'];

            // Perubahan waktu dan toleransi baru efektif mulai besok.
            if (
                $existing['start'] !== $details['start']
                || $existing['end'] !== $details['end']
                || $existing['grace_minutes'] !== $graceMinutes
            ) {
                $state['schedules'][$id]['pending_hours'] = [
                    'start' => $details['start'],
                    'end' => $details['end'],
                    'grace_minutes' => $graceMinutes,
                    'effective_on' => $effectiveOn,
                ];
            } else {
                $state['schedules'][$id]['pending_hours'] = null;
            }
        }

        // Pemilihan anggota merupakan keadaan akhir yang diminta Admin untuk besok.
        foreach (EmployeeData::all() as $employee) {
            $employeeId = $employee['id'];
            $assignedTomorrow = self::assignedScheduleId($state, $employeeId, true);
            $selected = in_array($employeeId, $employeeIds, true);

            if ($selected) {
                $targetId = $id;
            } elseif ($assignedTomorrow === $id) {
                $targetId = self::DEFAULT_ID;
            } else {
                continue;
            }

            $assignedToday = self::assignedScheduleId($state, $employeeId, false);

            if ($targetId === $assignedToday) {
                unset($state['pending_assignments'][$employeeId]);
            } else {
                $state['pending_assignments'][$employeeId] = [
                    'schedule_id' => $targetId,
                    'effective_on' => $effectiveOn,
                ];
            }
        }

        self::put($state);

        return $id;
    }
}