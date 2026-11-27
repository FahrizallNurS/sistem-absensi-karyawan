<?php

namespace App\Actions\Schedules;

use App\Enums\Peruntukan;
use App\Models\JadwalKaryawan;
use App\Models\JadwalKerja;
use App\Models\User;
use App\Support\Schedules\ScheduleOverview;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SaveWorkSchedule
{
    public function __construct(
        private readonly ScheduleOverview $overview,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  Kolom jadwal. "peruntukan" hanya dibaca saat jadwal baru dibuat.
     * @param  list<int|string>  $employeeIds
     */
    public function handle(
        ?JadwalKerja $schedule,
        array $attributes,
        array $employeeIds,
        ?User $actor = null,
    ): JadwalKerja {
        return DB::transaction(function () use ($schedule, $attributes, $employeeIds, $actor): JadwalKerja {
            $root = $schedule === null
                ? $this->createRoot($attributes)
                : $schedule->root();

            if ($root->is_default && ! $actor?->canAccessOwnerPanel()) {
                throw new InvalidArgumentException('Jadwal default hanya dapat diubah oleh Owner.');
            }

            if ($schedule !== null) {
                $this->saveVersion($root, $attributes);
            }

            // Jadwal default berlaku global; mengubahnya tidak boleh membuat penugasan per akun.
            if (! $root->is_default) {
                $this->syncAssignments($root, $employeeIds);
            }

            return $root->refresh();
        });
    }

    private function createRoot(array $attributes): JadwalKerja
    {
        return JadwalKerja::create([
            ...$this->scheduleColumns($attributes),
            'induk_jadwal_id' => null,
            'peruntukan' => $attributes['peruntukan'] ?? Peruntukan::Karyawan,
            'berlaku_mulai' => null,
        ]);
    }

    private function createVersion(JadwalKerja $root, array $attributes, CarbonImmutable $startsOn): JadwalKerja
    {
        return JadwalKerja::create([
            ...$this->scheduleColumns($attributes),
            'induk_jadwal_id' => $root->id,
            'peruntukan' => $root->peruntukan,
            'berlaku_mulai' => $startsOn->toDateString(),
        ]);
    }

    /** Kolom yang sama untuk jadwal induk maupun setiap versinya. */
    private function scheduleColumns(array $attributes): array
    {
        return [
            'nama_jadwal' => $attributes['nama_jadwal'],
            'jam_masuk' => $attributes['jam_masuk'],
            'jam_pulang' => $attributes['jam_pulang'],
            'toleransi_terlambat' => $attributes['toleransi_terlambat'],
            'is_default' => false,
            'is_active' => true,
            'hari_kerja' => $attributes['hari_kerja'] ?? JadwalKerja::HARI_KERJA_DEFAULT,
        ];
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
            } else {
                $pending->update($this->scheduleColumns($attributes));
            }

            return;
        }

        if (! $this->matches($current, $attributes)) {
            $this->createVersion($root, $attributes, $tomorrow);
        }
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
        $selected = array_values(array_unique(array_map('intval', $employeeIds)));

        $this->assertSelectionMatchesAudience($root->peruntukan, $selected);

        $currentMembers = $this->overview->memberIdsForTomorrow($root->id, $root->peruntukan);

        foreach (array_diff($selected, $currentMembers) as $employeeId) {
            $this->assignToGroup($employeeId, $root->id, $tomorrow);
        }

        foreach (array_diff($currentMembers, $selected) as $employeeId) {
            $this->removeFromGroup($employeeId, $root->id, $tomorrow);
        }
    }

    /** Pagar terakhir agar satu jam kerja tidak pernah berisi admin dan karyawan sekaligus. */
    private function assertSelectionMatchesAudience(Peruntukan $audience, array $selected): void
    {
        $allowed = $this->overview->activeEmployees($audience)->pluck('id')->all();

        if (array_diff($selected, $allowed) !== []) {
            throw new InvalidArgumentException(
                "Jam kerja ini hanya dapat diterapkan pada {$audience->label()}."
            );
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
    // assignToGroup(), removeFromGroup(), dropAssignments(): tidak berubah.
}
