<?php

namespace App\Support\Schedules;

use App\Enums\Peruntukan;
use App\Models\JadwalKaryawan;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Support\Profile\ProfilePhoto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use RuntimeException;

final class ScheduleOverview
{
    public function activeEmployees(Peruntukan $audience = Peruntukan::Karyawan): Collection
    {
        return Karyawan::query()
            ->with('user')
            ->whereHas('user', function (Builder $query) use ($audience): void {
                $query->where('is_active', true)
                    ->where('role', $audience->value);
            })
            ->orderBy('id')
            ->get();
    }

    public function allVersions(): Collection
    {
        return JadwalKerja::query()
            ->aktif()
            ->orderBy('id')
            ->get();
    }

    public function assignmentMapForDate(Collection $employees, CarbonImmutable $date): Collection
    {
        if ($employees->isEmpty()) {
            return collect();
        }

        return JadwalKaryawan::query()
            ->with('jadwalKerja')
            ->whereIn('karyawan_id', $employees->pluck('id'))
            ->berlakuPada($date)
            ->whereHas('jadwalKerja', fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('berlaku_mulai')
            ->orderBy('id')
            ->get()
            ->keyBy('karyawan_id');
    }

    public function effectiveVersion(
        int $groupId,
        CarbonImmutable $date,
        ?Collection $versions = null,
    ): ?JadwalKerja {
        $versions ??= $this->allVersions();

        return $versions
            ->filter(fn (JadwalKerja $schedule): bool => $schedule->grupId() === $groupId
                && ($schedule->berlaku_mulai === null
                    || $schedule->berlaku_mulai->lte($date)))
            ->sortByDesc(fn (JadwalKerja $schedule): string => sprintf(
                '%s-%010d',
                $schedule->berlaku_mulai?->format('Y-m-d') ?? '0000-00-00',
                $schedule->id,
            ))
            ->first();
    }

    public function pendingVersion(
        int $groupId,
        CarbonImmutable $today,
        ?Collection $versions = null,
    ): ?JadwalKerja {
        $versions ??= $this->allVersions();

        return $versions
            ->filter(fn (JadwalKerja $schedule): bool => $schedule->grupId() === $groupId
                && $schedule->berlaku_mulai !== null
                && $schedule->berlaku_mulai->gt($today))
            ->sortBy(fn (JadwalKerja $schedule): string => sprintf(
                '%s-%010d',
                $schedule->berlaku_mulai->format('Y-m-d'),
                $schedule->id,
            ))
            ->first();
    }

    public function scheduleForEmployee(
        int $employeeId,
        Collection $assignments,
        Collection $versions,
        CarbonImmutable $date,
    ): JadwalKerja {
        $assignment = $assignments->get($employeeId);
        $groupId = $assignment?->jadwalKerja?->grupId();

        if ($groupId !== null) {
            $version = $this->effectiveVersion($groupId, $date, $versions);

            if ($version !== null) {
                return $version;
            }
        }

        return $this->defaultVersion($versions, $date);

    }

    public function scheduleRows(Peruntukan $audience = Peruntukan::Karyawan): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $tomorrow = $today->addDay();
        $employees = $this->activeEmployees($audience);
        $versions = $this->allVersions();
        $tomorrowAssignments = $this->assignmentMapForDate($employees, $tomorrow);
        $counts = [];

        foreach ($employees as $employee) {
            $schedule = $this->scheduleForEmployee(
                $employee->id,
                $tomorrowAssignments,
                $versions,
                $tomorrow,
            );

            $counts[$schedule->grupId()] = ($counts[$schedule->grupId()] ?? 0) + 1;
        }

        return $versions
            ->filter(fn (JadwalKerja $schedule): bool => $schedule->induk_jadwal_id === null
                && $schedule->isAvailableFor($audience))
            ->sortBy(fn (JadwalKerja $schedule): string => sprintf(
                '%d-%010d',
                $schedule->is_default ? 0 : 1,
                $schedule->id,
            ))
            ->map(function (JadwalKerja $root) use ($today, $versions, $counts): array {
                $effective = $this->effectiveVersion($root->id, $today, $versions) ?? $root;
                $pending = $this->pendingVersion($root->id, $today, $versions);
                $pendingChanged = $pending !== null && (
                    $pending->nama_jadwal !== $effective->nama_jadwal
                    || $pending->jam_masuk !== $effective->jam_masuk
                    || $pending->jam_pulang !== $effective->jam_pulang
                    || $pending->toleransi_terlambat !== $effective->toleransi_terlambat
                    || collect($pending->hari_kerja ?? [])->sort()->values()->all() !== collect($effective->hari_kerja ?? [])->sort()->values()->all()
                );

                return [
                    'id' => $root->id,
                    'name' => $effective->nama_jadwal,
                    'start' => substr($effective->jam_masuk, 0, 5),
                    'end' => substr($effective->jam_pulang, 0, 5),
                    'grace_minutes' => $effective->toleransi_terlambat,
                    'hari_kerja' => $effective->hari_kerja,
                    'is_default' => $root->is_default,
                    'member_count' => $counts[$root->id] ?? 0,
                    'pending_hours' => $pendingChanged ? [
                        'name' => $pending->nama_jadwal,
                        'start' => substr($pending->jam_masuk, 0, 5),
                        'end' => substr($pending->jam_pulang, 0, 5),
                        'grace_minutes' => $pending->toleransi_terlambat,
                        'hari_kerja' => $pending->hari_kerja,
                    ] : null,
                ];
            })
            ->values()
            ->all();
    }

    public function employeeRows(Peruntukan $audience = Peruntukan::Karyawan): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $tomorrow = $today->addDay();
        $employees = $this->activeEmployees($audience);
        $versions = $this->allVersions();
        $todayAssignments = $this->assignmentMapForDate($employees, $today);
        $tomorrowAssignments = $this->assignmentMapForDate($employees, $tomorrow);

        return $employees
            ->map(function (Karyawan $employee) use (
                $today,
                $tomorrow,
                $versions,
                $todayAssignments,
                $tomorrowAssignments,
            ): array {
                $todaySchedule = $this->scheduleForEmployee(
                    $employee->id,
                    $todayAssignments,
                    $versions,
                    $today,
                );
                $tomorrowSchedule = $this->scheduleForEmployee(
                    $employee->id,
                    $tomorrowAssignments,
                    $versions,
                    $tomorrow,
                );

                return [
                    'id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'name' => $employee->user->nama,
                    'photo_url' => ProfilePhoto::ownerUrl($employee->user),
                    'position' => $employee->jabatan,
                    'schedule_today' => $this->employeeSchedulePayload($todaySchedule),
                    'schedule_tomorrow' => $this->employeeSchedulePayload($tomorrowSchedule),
                    'changes_tomorrow' => $todaySchedule->id !== $tomorrowSchedule->id,
                ];
            })
            ->all();
    }

    public function memberIdsForTomorrow(int $groupId, Peruntukan $audience = Peruntukan::Karyawan): array
    {
        $tomorrow = CarbonImmutable::today('Asia/Jakarta')->addDay();
        $employees = $this->activeEmployees($audience);
        $versions = $this->allVersions();
        $assignments = $this->assignmentMapForDate($employees, $tomorrow);

        return $employees
            ->filter(fn (Karyawan $employee): bool => $this->scheduleForEmployee(
                $employee->id,
                $assignments,
                $versions,
                $tomorrow,
            )->grupId() === $groupId)
            ->pluck('id')
            ->all();
    }

    private function employeeSchedulePayload(JadwalKerja $schedule): array
    {
        return [
            'id' => $schedule->id,
            'group_id' => $schedule->grupId(),
            'name' => $schedule->nama_jadwal,
            'start' => substr($schedule->jam_masuk, 0, 5),
            'end' => substr($schedule->jam_pulang, 0, 5),
            'hari_kerja' => $schedule->hari_kerja,
            'is_default' => $schedule->is_default,
            'pending_hours' => null,
        ];
    }

     private function defaultVersion(Collection $versions, CarbonImmutable $date): JadwalKerja
    {
        $root = $versions->first(
            fn (JadwalKerja $schedule): bool => $schedule->is_default
                && $schedule->induk_jadwal_id === null,
        ) ?? throw new RuntimeException('Jadwal kerja default belum dikonfigurasi.');

        return $this->effectiveVersion($root->id, $date, $versions) ?? $root;
    }
}
