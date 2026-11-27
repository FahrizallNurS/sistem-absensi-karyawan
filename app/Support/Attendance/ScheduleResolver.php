<?php

namespace App\Support\Attendance;

use App\Exceptions\Device\DeviceException;
use App\Models\JadwalKaryawan;
use App\Models\JadwalKerja;
use Carbon\CarbonInterface;

final class ScheduleResolver
{
    public function forDate(int $karyawanId, CarbonInterface $date): JadwalKerja
    {
        $day = $date->toDateString();

        $assigned = JadwalKaryawan::query()
            ->with('jadwalKerja')
            ->where('karyawan_id', $karyawanId)
            ->berlakuPada($day)
            ->whereHas('jadwalKerja', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();

        $groupId = $assigned !== null
            ? $assigned->jadwalKerja->grupId()
            : $this->defaultGroupId();

        return $this->effectiveVersion($groupId, $day);
    }

    /**
     * Jadwal efektif banyak karyawan pada satu tanggal, dengan aturan yang
     * sama seperti forDate() tetapi dimuat sekaligus (tanpa N+1).
     * Karyawan yang jadwalnya tidak dapat ditentukan tidak ikut dikembalikan.
     *
     * @param  list<int>  $karyawanIds
     * @return array<int, JadwalKerja>  Diindeks berdasarkan id karyawan.
     */
    public function forEmployees(array $karyawanIds, CarbonInterface $date): array
    {
        if ($karyawanIds === []) {
            return [];
        }

        $day = $date->toDateString();

        $groupIds = JadwalKaryawan::query()
        ->with('jadwalKerja')
        ->whereIn('karyawan_id', $karyawanIds)
        ->berlakuPada($day)
        ->whereHas('jadwalKerja', fn ($query) => $query->where('is_active', true))
        ->orderByDesc('berlaku_mulai')
        ->orderByDesc('id')
        ->get()
        ->unique('karyawan_id')
        ->mapWithKeys(fn (JadwalKaryawan $assignment): array => [
            $assignment->karyawan_id => $assignment->jadwalKerja->grupId(),
        ])
        ->toBase();

        $defaultGroupId = $groupIds->count() < count($karyawanIds)
            ? $this->findDefaultGroupId()
            : null;

        $versions = $this->effectiveVersions(
            $groupIds->push($defaultGroupId)->filter()->unique()->values()->all(),
            $day,
        );

        $schedules = [];

        foreach ($karyawanIds as $karyawanId) {
            $groupId = $groupIds->get($karyawanId, $defaultGroupId);
            $schedule = $groupId !== null ? $versions->get($groupId) : null;

            if ($schedule !== null) {
                $schedules[$karyawanId] = $schedule;
            }
        }

        return $schedules;
    }

    /** Id jadwal induk default (bukan salah satu versinya). */
    private function defaultGroupId(): int
    {
        return $this->findDefaultGroupId()
            ?? throw DeviceException::scheduleNotConfigured();
    }

    private function findDefaultGroupId(): ?int
    {
        $id = JadwalKerja::query()
            ->where('is_default', true)
            ->whereNull('induk_jadwal_id')
            ->aktif()
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function effectiveVersion(int $groupId, string $day): JadwalKerja
    {
        return JadwalKerja::query()
            ->where(function ($query) use ($groupId): void {
                $query->whereKey($groupId)
                    ->orWhere('induk_jadwal_id', $groupId);
            })
            ->aktif()
            ->where(function ($query) use ($day): void {
                $query->whereNull('berlaku_mulai')
                    ->orWhereDate('berlaku_mulai', '<=', $day);
            })
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first()
            ?? throw DeviceException::scheduleNotConfigured();
    }

    /**
     * Versi jadwal yang berlaku pada $day untuk tiap grup.
     *
     * @param  list<int>  $groupIds
     * @return \Illuminate\Support\Collection<int, JadwalKerja>  Diindeks berdasarkan id grup.
     */
    private function effectiveVersions(array $groupIds, string $day): \Illuminate\Support\Collection
    {
        if ($groupIds === []) {
            return collect();
        }

        return JadwalKerja::query()
            ->where(function ($query) use ($groupIds): void {
                $query->whereIn('id', $groupIds)
                    ->orWhereIn('induk_jadwal_id', $groupIds);
            })
            ->aktif()
            ->where(function ($query) use ($day): void {
                $query->whereNull('berlaku_mulai')
                    ->orWhereDate('berlaku_mulai', '<=', $day);
            })
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (JadwalKerja $version): int => $version->grupId())
            ->map(fn ($versions): JadwalKerja => $versions->first());
    }
}