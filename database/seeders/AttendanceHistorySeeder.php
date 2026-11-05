<?php

namespace Database\Seeders;

use App\Actions\Attendance\RebuildDailyRecap;
use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use App\Exceptions\Device\DeviceException;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\LokasiKantor;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Support\Attendance\ScheduleResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class AttendanceHistorySeeder extends Seeder
{
    private const EMAIL = 'ajii@gmail.com';

    private const MARKER = 'Seed riwayat presensi mobile';

    private CarbonImmutable $now;

    private ScheduleResolver $schedules;

    private RebuildDailyRecap $recap;

    public function run(): void
    {
        $employee = Karyawan::query()
            ->whereHas('user', fn ($query) => $query->where('email', self::EMAIL))
            ->first();

        if ($employee === null) {
            throw new RuntimeException(
                'Karyawan dengan email '.self::EMAIL.' tidak ditemukan.'
            );
        }

        $this->now = CarbonImmutable::now(config('attendance.mobile.timezone'));
        $this->schedules = app(ScheduleResolver::class);
        $this->recap = app(RebuildDailyRecap::class);

        $dates = $this->workingDates();

        if ($dates === []) {
            $this->command?->warn(
                'Belum ada hari kerja pada bulan berjalan. Seeder tidak membuat data.'
            );

            return;
        }

        $office = LokasiKantor::query()->active()->first();

        $this->deleteSeededData($employee, $dates);

        $lastIndex = count($dates) - 1;

        foreach ($dates as $index => $date) {
            $fromEnd = $lastIndex - $index;

            match (true) {
                $fromEnd === 1 => $this->seedIzin($employee, $date),
                $fromEnd === 2 => $this->seedCuti($employee, $date),
                default => $this->seedHadir(
                    $employee,
                    $date,
                    $office,
                    $index,
                    $fromEnd === 0,
                    $fromEnd === 0 || $index % 4 === 0,
                ),
            };
        }

        $extraCutiDate = $this->nextWorkingDate();
        $this->seedCuti($employee, $extraCutiDate);

        $first = $dates[0]->toDateString();
        $last = $dates[$lastIndex]->toDateString();

        $this->command?->info(
            'Riwayat presensi '.self::EMAIL
            ." dibuat: {$first} s/d {$last}."
            ." Cuti tambahan: {$extraCutiDate->toDateString()}."
        );
    }

    private function seedHadir(
        Karyawan $employee,
        CarbonImmutable $date,
        ?LokasiKantor $office,
        int $index,
        bool $isLatest,
        bool $withOvertime,
    ): void {
        $schedule = $this->scheduleFor($employee, $date);

        $checkIn = $date
            ->setTimeFromTimeString($schedule->jam_masuk)
            ->subMinutes(5 + ($date->day % 6));

        if ($isLatest && $date->isSameDay($this->now) && $this->now->lt($checkIn)) {
            $checkIn = $this->now->subMinutes(5);
        }

        $checkOut = $date
            ->setTimeFromTimeString($schedule->jam_pulang)
            ->addMinutes(2 + ($date->day % 9));

        if ($isLatest && $date->isSameDay($this->now) && $this->now->lt($checkOut)) {
            $checkOut = null;
        }

        $source = $office !== null && $index % 2 === 0
            ? SumberPresensi::MobileGps
            : SumberPresensi::IotFingerprint;

        $this->createLog(
            $employee,
            $date,
            JenisPresensi::Masuk,
            $checkIn,
            $source,
            $office,
        );

        if ($checkOut !== null) {
            $this->createLog(
                $employee,
                $date,
                JenisPresensi::Keluar,
                $checkOut,
                $source,
                $office,
            );
        }

        $this->recap->handle($employee->id, $date);

        if ($withOvertime) {
            $this->seedOvertime($employee, $date, $schedule);
        }
    }

    private function seedIzin(Karyawan $employee, CarbonImmutable $date): void
    {
        $schedule = $this->scheduleFor($employee, $date);

        $this->seedNonAttendanceRecap($employee, $date, $schedule, 'Izin');

        PengajuanIzin::updateOrCreate([
            'karyawan_id' => $employee->id,
            'tanggal_mulai' => $date->toDateString(),
            'tanggal_selesai' => $date->toDateString(),
        ], [
            'jenis_izin' => 'Sakit',
            'keterangan' => self::MARKER.' - izin sakit',
            'status' => 'Disetujui',
            'diproses_pada' => $date->subDay()->setTime(9, 0),
        ]);
    }

    private function seedCuti(Karyawan $employee, CarbonImmutable $date): void
    {
        $schedule = $this->scheduleFor($employee, $date);

        $this->seedNonAttendanceRecap($employee, $date, $schedule, 'Cuti');

        PengajuanCuti::updateOrCreate([
            'karyawan_id' => $employee->id,
            'tanggal_mulai' => $date->toDateString(),
            'tanggal_selesai' => $date->toDateString(),
        ], [
            'jenis_cuti' => 'Cuti Tahunan',
            'keterangan' => self::MARKER.' - cuti tahunan',
            'status' => 'Disetujui',
            'diproses_pada' => $date->subDay()->setTime(9, 0),
        ]);
    }

    private function seedOvertime(
        Karyawan $employee,
        CarbonImmutable $date,
        JadwalKerja $schedule,
    ): void {
        $start = $date->setTimeFromTimeString($schedule->jam_pulang);
        $end = $start->addHours(3);

        PengajuanLembur::updateOrCreate([
            'karyawan_id' => $employee->id,
            'tanggal_lembur' => $date->toDateString(),
        ], [
            'jam_mulai' => $start->format('H:i:s'),
            'jam_selesai' => $end->format('H:i:s'),
            'alasan_lembur' => self::MARKER.' - lembur',
            'status' => 'Disetujui',
            'diproses_pada' => $date->subDay()->setTime(9, 0),
        ]);
    }

    private function seedNonAttendanceRecap(
        Karyawan $employee,
        CarbonImmutable $date,
        JadwalKerja $schedule,
        string $status,
    ): void {
        RekapPresensi::updateOrCreate([
            'karyawan_id' => $employee->id,
            'tanggal_presensi' => $date->toDateString(),
        ], [
            'jadwal_kerja_id' => $schedule->id,
            'waktu_masuk' => null,
            'waktu_keluar' => null,
            'status_kehadiran' => $status,
            'menit_terlambat' => null,
            'catatan' => self::MARKER,
        ]);
    }

    private function createLog(
        Karyawan $employee,
        CarbonImmutable $date,
        JenisPresensi $jenis,
        CarbonImmutable $at,
        SumberPresensi $source,
        ?LokasiKantor $office,
    ): void {
        $attributes = [
            'uuid_presensi' => $this->seedUuid($employee->id, $date, $jenis),
            'karyawan_id' => $employee->id,
            'jenis_presensi' => $jenis,
            'sumber_presensi' => $source,
            'waktu_presensi' => $at,
        ];

        if (
            $source === SumberPresensi::MobileGps
            && $office !== null
            && $office->latitude !== null
            && $office->longitude !== null
            && $office->radius_meter !== null
        ) {
            $attributes += [
                'lokasi_kantor_id' => $office->id,
                'latitude' => (float) $office->latitude,
                'longitude' => (float) $office->longitude,
                'akurasi_meter' => 15,
                'jarak_meter' => 0,
                'kantor_nama' => $office->nama_kantor,
                'kantor_latitude' => (float) $office->latitude,
                'kantor_longitude' => (float) $office->longitude,
                'kantor_radius_meter' => $office->radius_meter,
            ];
        }

        LogPresensi::updateOrCreate(
            ['uuid_presensi' => $attributes['uuid_presensi']],
            $attributes,
        );
    }

    private function scheduleFor(Karyawan $employee, CarbonImmutable $date): JadwalKerja
    {
        try {
            return $this->schedules->forDate($employee->id, $date);
        } catch (DeviceException) {
            throw new RuntimeException(
                'Jadwal kerja belum tersedia. Jalankan JadwalKerjaSeeder terlebih dahulu.'
            );
        }
    }

    private function deleteSeededData(Karyawan $employee, array $dates): void
    {
        $uuids = [];

        foreach ($dates as $date) {
            foreach ([JenisPresensi::Masuk, JenisPresensi::Keluar] as $jenis) {
                $uuids[] = $this->seedUuid($employee->id, $date, $jenis);
            }
        }

        LogPresensi::query()->whereIn('uuid_presensi', $uuids)->delete();

        PengajuanIzin::query()
            ->where('karyawan_id', $employee->id)
            ->where('keterangan', 'like', self::MARKER.'%')
            ->delete();

        PengajuanCuti::query()
            ->where('karyawan_id', $employee->id)
            ->where('keterangan', 'like', self::MARKER.'%')
            ->delete();

        PengajuanLembur::query()
            ->where('karyawan_id', $employee->id)
            ->where('alasan_lembur', 'like', self::MARKER.'%')
            ->delete();

        RekapPresensi::query()
            ->where('karyawan_id', $employee->id)
            ->where('catatan', self::MARKER)
            ->delete();
    }

    private function seedUuid(int $employeeId, CarbonImmutable $date, JenisPresensi $jenis): string
    {
        return Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            "sistem-absensi:attendance-history:{$employeeId}:{$date->toDateString()}:{$jenis->value}",
        )->toString();
    }

    private function nextWorkingDate(): CarbonImmutable
    {
        $date = $this->now->addDay();

        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        return $date;
    }

    private function workingDates(): array
    {
        $dates = [];
        $date = $this->now->startOfMonth();

        while ($date->lte($this->now)) {
            if (! $date->isWeekend()) {
                $dates[] = $date;
            }

            $date = $date->addDay();
        }

        return $dates;
    }
}
