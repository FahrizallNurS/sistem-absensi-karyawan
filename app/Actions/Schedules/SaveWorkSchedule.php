<?php

namespace App\Actions\Schedules;

use App\Models\JadwalKaryawan;
use App\Models\JadwalKerja;
use App\Support\Schedules\ScheduleOverview;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SaveWorkSchedule
{
    public function __construct(
        private readonly ScheduleOverview $overview,
    ) {}

    public function handle(
        ?JadwalKerja $schedule,
        array $attributes,
        array $employeeIds,
    ): JadwalKerja {
        return DB::transaction(function () use ($schedule, $attributes, $employeeIds): JadwalKerja {
            $root = $schedule === null
                ? $this->createRoot($attributes)
                : $this->rootFor($schedule);

            if ($root->is_default) {
                throw new InvalidArgumentException('Jadwal default tidak dapat diubah.');
            }

            if ($schedule !== null) {
                $this->saveVersion($root, $attributes);
            }

            $this->syncAssignments($root, $employeeIds);

            return $root->refresh();
        });
    }

    private function createRoot(array $attributes): JadwalKerja
    {
        return JadwalKerja::create([
            'induk_jadwal_id' => null,
            'nama_jadwal' => $attributes['nama_jadwal'],
            'jam_masuk' => $attributes['jam_masuk'],
            'jam_pulang' => $attributes['jam_pulang'],
            'toleransi_terlambat' => $attributes['toleransi_terlambat'],
            'is_default' => false,
            'is_active' => true,
            'berlaku_mulai' => null,
            'hari_kerja' => $attributes['hari_kerja'] ?? ['senin', 'selasa', 'rabu', 'kamis', 'jumat'],
        ]);
    }

    private function rootFor(JadwalKerja $schedule): JadwalKerja
    {
        return $schedule->induk_jadwal_id === null
            ? $schedule
            : JadwalKerja::query()->findOrFail($schedule->induk_jadwal_id);
    }

    private function saveVersion(JadwalKerja $root, array $attributes): void
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $tomorrow = $today->addDay();
        $current = $this->overview->effectiveVersion($root->id, $today) ?? $root;
        $pending = JadwalKerja::query()
            ->where('induk_jadwal_id', $root->id)
            ->whereDate('berlaku_mulai', $tomorrow->toDateString())
            ->first();

        if ($pending !== null) {
            if ($this->matches($current, $attributes)) {
                $pending->delete();

                return;
            }

            $pending->update($attributes);

            return;
        }

        if ($this->matches($current, $attributes)) {
            return;
        }

        JadwalKerja::create([
            'induk_jadwal_id' => $root->id,
            'nama_jadwal' => $attributes['nama_jadwal'],
            'jam_masuk' => $attributes['jam_masuk'],
            'jam_pulang' => $attributes['jam_pulang'],
            'toleransi_terlambat' => $attributes['toleransi_terlambat'],
            'is_default' => false,
            'is_active' => true,
            'berlaku_mulai' => $tomorrow->toDateString(),
            'hari_kerja' => $attributes['hari_kerja'] ?? ['senin', 'selasa', 'rabu', 'kamis', 'jumat'],
        ]);
    }

    private function matches(JadwalKerja $schedule, array $attributes): bool
    {
        return $schedule->nama_jadwal === $attributes['nama_jadwal']
            && substr($schedule->jam_masuk, 0, 5) === $attributes['jam_masuk']
            && substr($schedule->jam_pulang, 0, 5) === $attributes['jam_pulang']
            && $schedule->toleransi_terlambat === (int) $attributes['toleransi_terlambat']
            && collect($schedule->hari_kerja ?? [])->sort()->values()->all() === collect($attributes['hari_kerja'] ?? [])->sort()->values()->all();
    }

    private function syncAssignments(JadwalKerja $root, array $employeeIds): void
    {
        $tomorrow = CarbonImmutable::today('Asia/Jakarta')->addDay();
        $currentMembers = $this->overview->memberIdsForTomorrow($root->id);
        $selected = array_values(array_unique(array_map('intval', $employeeIds)));

        foreach (array_diff($selected, $currentMembers) as $employeeId) {
            $this->assignToGroup($employeeId, $root->id, $tomorrow);
        }

        foreach (array_diff($currentMembers, $selected) as $employeeId) {
            $this->removeFromGroup($employeeId, $root->id, $tomorrow);
        }
    }

    private function assignToGroup(int $employeeId, int $groupId, CarbonImmutable $effectiveOn): void
    {
        $day = $effectiveOn->toDateString();

        $this->dropAssignments($employeeId, $effectiveOn);

        $nextStart = JadwalKaryawan::query()
            ->where('karyawan_id', $employeeId)
            ->whereDate('berlaku_mulai', '>', $day)
            ->orderBy('berlaku_mulai')
            ->value('berlaku_mulai');

        $endsOn = $nextStart === null
            ? null
            : CarbonImmutable::parse($nextStart)->subDay()->toDateString();

        JadwalKaryawan::updateOrCreate(
            [
                'karyawan_id' => $employeeId,
                'berlaku_mulai' => $day,
            ],
            [
                'jadwal_kerja_id' => $groupId,
                'berlaku_sampai' => $endsOn,
            ],
        );
    }

    private function removeFromGroup(int $employeeId, int $groupId, CarbonImmutable $effectiveOn): void
    {
        $this->dropAssignments($employeeId, $effectiveOn, $groupId);
    }

    private function dropAssignments(
        int $employeeId,
        CarbonImmutable $effectiveOn,
        ?int $groupId = null,
    ): void {
        $day = $effectiveOn->toDateString();
        $previousDay = $effectiveOn->subDay()->toDateString();

        $assignments = JadwalKaryawan::query()
            ->with('jadwalKerja')
            ->where('karyawan_id', $employeeId)
            ->berlakuPada($day)
            ->get();

        foreach ($assignments as $assignment) {
            if ($groupId !== null && $assignment->jadwalKerja->grupId() !== $groupId) {
                continue;
            }

            if ($assignment->berlaku_mulai->toDateString() >= $day) {
                $assignment->delete();

                continue;
            }

            $assignment->update(['berlaku_sampai' => $previousDay]);
        }
    }
}
