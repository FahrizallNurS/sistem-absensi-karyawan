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
use App\Models\RekapPresensi;
use App\Support\Attendance\ScheduleResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class AttendanceHistoryEmp007SeptemberSeeder extends Seeder
{
    private const EMPLOYEE_ID = 7;

    private const YEAR = 2026;

    private const MONTH = 9;

    private const IZIN_DAY = 29;

    private const CUTI_DAY = 28;

    private const MISSING_CHECKOUT_DAY = 30;

    private const MARKER = 'Seed riwayat presensi EMP-007 September 2026';

    private const UUID_PREFIX = 'sistem-absensi:attendance-history:emp-007:2026-09';

    private ScheduleResolver $schedules;

    private RebuildDailyRecap $recap;

    private ?LokasiKantor $office;

    public function run(): void
    {
        $employee = Karyawan::query()->find(self::EMPLOYEE_ID);

        if ($employee === null || $employee->employee_code !== 'EMP-007') {
            throw new RuntimeException('Karyawan EMP-007 tidak ditemukan.');
        }

        $this->schedules = app(ScheduleResolver::class);
        $this->recap = app(RebuildDailyRecap::class);
        $this->office = LokasiKantor::query()
            ->active()
            ->orderBy('id')
            ->first();

        $dates = $this->workingDates();

        $this->deleteSeededData($employee, $dates);

        foreach ($dates as $index => $date) {
            if ($date->day === self::IZIN_DAY) {
                $this->seedIzin($employee, $date);

                continue;
            }

            if ($date->day === self::CUTI_DAY) {
                $this->seedCuti($employee, $date);

                continue;
            }

            $this->seedHadir(
                $employee,
                $date,
                $index,
                $date->day === self::MISSING_CHECKOUT_DAY,
            );
        }

        $this->command?->info(
            'Riwayat presensi EMP-007 September '.self::YEAR
            .' dibuat: '.$dates[0]->toDateString()
            .' s/d '.$dates[count($dates) - 1]->toDateString().'.'
        );
    }

    private function seedHadir(
        Karyawan $employee,
        CarbonImmutable $date,
        int $index,
        bool $missingCheckout,
    ): void {
        $schedule = $this->scheduleFor($employee, $date);

        $checkIn = $date
            ->setTimeFromTimeString($schedule->jam_masuk)
            ->subMinutes(2 + ($date->day % 6));

        $checkOut = $missingCheckout
            ? null
            : $date
                ->setTimeFromTimeString($schedule->jam_pulang)
                ->addMinutes(1 + ($date->day % 8));

        $source = $index % 3 === 0
            ? SumberPresensi::MobileGps
            : SumberPresensi::IotFingerprint;

        $this->createLog(
            $employee,
            $date,
            JenisPresensi::Masuk,
            $checkIn,
            $source,
        );

        if ($checkOut !== null) {
            $this->createLog(
                $employee,
                $date,
                JenisPresensi::Keluar,
                $checkOut,
                $source,
            );
        }

        $this->recap->handle($employee->id, $date);

        RekapPresensi::query()
            ->where('karyawan_id', $employee->id)
            ->whereDate('tanggal_presensi', $date->toDateString())
            ->update(['catatan' => self::MARKER]);
    }

    private function seedIzin(Karyawan $employee, CarbonImmutable $date): void
    {
        $schedule = $this->scheduleFor($employee, $date);

        $this->seedNonAttendanceRecap($employee, $date, $schedule, 'Izin');

        PengajuanIzin::updateOrCreate([
            'karyawan_id' => $employee->id,
            'tanggal_mulai' => $date->toDateString(),
            'tanggal_selesai' => $date->toDateString(),
            'keterangan' => self::MARKER.' - izin sakit',
        ], [
            'jenis_izin' => 'Sakit',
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
            'keterangan' => self::MARKER.' - cuti tahunan',
        ], [
            'jenis_cuti' => 'Cuti Tahunan',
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
            && $this->office !== null
            && $this->office->latitude !== null
            && $this->office->longitude !== null
            && $this->office->radius_meter !== null
        ) {
            $attributes += [
                'lokasi_kantor_id' => $this->office->id,
                'latitude' => (float) $this->office->latitude,
                'longitude' => (float) $this->office->longitude,
                'akurasi_meter' => 15,
                'jarak_meter' => 0,
                'kantor_nama' => $this->office->nama_kantor,
                'kantor_latitude' => (float) $this->office->latitude,
                'kantor_longitude' => (float) $this->office->longitude,
                'kantor_radius_meter' => $this->office->radius_meter,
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

        [$start, $end] = $this->monthBounds();

        RekapPresensi::query()
            ->where('karyawan_id', $employee->id)
            ->whereBetween('tanggal_presensi', [$start, $end])
            ->where('catatan', self::MARKER)
            ->delete();

        PengajuanIzin::query()
            ->where('karyawan_id', $employee->id)
            ->where('keterangan', 'like', self::MARKER.'%')
            ->delete();

        PengajuanCuti::query()
            ->where('karyawan_id', $employee->id)
            ->where('keterangan', 'like', self::MARKER.'%')
            ->delete();
    }

    private function seedUuid(int $employeeId, CarbonImmutable $date, JenisPresensi $jenis): string
    {
        return Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            self::UUID_PREFIX.":{$employeeId}:{$date->toDateString()}:{$jenis->value}",
        )->toString();
    }

    private function workingDates(): array
    {
        $dates = [];
        $date = CarbonImmutable::create(
            self::YEAR,
            self::MONTH,
            1,
            0,
            0,
            0,
            config('attendance.mobile.timezone'),
        );
        $end = $date->endOfMonth();

        while ($date->lte($end)) {
            if (! $date->isWeekend()) {
                $dates[] = $date;
            }

            $date = $date->addDay();
        }

        return $dates;
    }

    private function monthBounds(): array
    {
        $start = CarbonImmutable::create(
            self::YEAR,
            self::MONTH,
            1,
            0,
            0,
            0,
            config('attendance.mobile.timezone'),
        );

        return [$start->toDateString(), $start->endOfMonth()->toDateString()];
    }
}
