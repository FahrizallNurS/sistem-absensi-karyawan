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
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use RuntimeException;

/**
 * Riwayat presensi untuk semua karyawan aktif: mulai dari tanggal pendaftaran
 * (dalam jendela bulan berjalan dan dua bulan sebelumnya) sampai hari ini.
 *
 * - Data dibuat dari log presensi dan pengajuan, lalu rekap dibangun oleh
 *   RebuildDailyRecap, sehingga sama seperti data hasil pemakaian nyata.
 * - Tiap karyawan mendapat pola kehadiran bergilir (PROFILES) agar angka
 *   Kehadiran, Terlambat, dan Tanpa Absensi bervariasi. Hasilnya deterministik.
 * - Hanya hari kerja menurut jadwal karyawan yang diisi.
 * - Aman dijalankan ulang: data seeder dihapus lalu dibuat lagi. Hari yang sudah
 *   punya log atau izin/cuti di luar seeder ini (mis. seeder EMP-007) dilewati.
 */
class AttendanceHistorySeeder extends Seeder
{
    private const MARKER = 'Seed riwayat presensi mobile';

    /** Jumlah bulan yang diisi, termasuk bulan berjalan. */
    private const MONTHS = 3;

    private const OVERTIME_HOURS = 2;

    /** Peluang (persen) per hari hadir. */
    private const OVERTIME_CHANCE = 12;

    private const FORGOT_CHECKOUT_CHANCE = 7;

    /**
     * Peluang (persen) per hari kerja. Sisanya hadir tepat waktu.
     * Dipilih bergiliran berdasarkan urutan karyawan.
     */
    private const PROFILES = [
        'rajin' => ['terlambat' => 0, 'tanpa_absensi' => 0, 'izin' => 2, 'cuti' => 2],
        'sering_terlambat' => ['terlambat' => 40, 'tanpa_absensi' => 2, 'izin' => 2, 'cuti' => 2],
        'kurang_disiplin' => ['terlambat' => 20, 'tanpa_absensi' => 10, 'izin' => 3, 'cuti' => 2],
        'sering_izin' => ['terlambat' => 10, 'tanpa_absensi' => 3, 'izin' => 10, 'cuti' => 6],
    ];

    private CarbonImmutable $now;

    private ScheduleResolver $schedules;

    private RebuildDailyRecap $recap;

    private ?LokasiKantor $office;

    public function run(): void
    {
        $this->now = CarbonImmutable::now(config('attendance.mobile.timezone'));
        $this->schedules = app(ScheduleResolver::class);
        $this->recap = app(RebuildDailyRecap::class);
        $this->office = LokasiKantor::query()->active()->orderBy('id')->first();

        $employees = Karyawan::query()->activeMatching()->orderBy('karyawan.id')->get();

        if ($employees->isEmpty()) {
            $this->command?->warn('Belum ada karyawan aktif. Seeder tidak membuat data.');

            return;
        }

        $dates = $this->dates();
        $profiles = array_values(self::PROFILES);

        DB::transaction(function () use ($employees, $dates, $profiles): void {
            $this->clearSeededData($employees, $dates);

            foreach ($employees->values() as $position => $employee) {
                $this->seedEmployee($employee, $profiles[$position % count($profiles)], $dates);
            }
        });

        $this->command?->info(sprintf(
            'Riwayat presensi dibuat untuk %d karyawan: %s s/d %s.',
            $employees->count(),
            $dates[0]->toDateString(),
            end($dates)->toDateString(),
        ));
    }

    /**
     * @param  array<string, int>  $profile
     * @param  list<CarbonImmutable>  $dates
     */
    private function seedEmployee(Karyawan $employee, array $profile, array $dates): void
    {
        $startDate = $this->startDateFor($employee, $dates[0]);

        if ($startDate === null) {
            return;
        }

        $employeeDates = array_values(array_filter(
            $dates,
            static fn (CarbonImmutable $date): bool => $date->gte($startDate),
        ));

        if ($employeeDates === []) {
            return;
        }

        $occupied = $this->occupiedDates($employee, $employeeDates);

        foreach ($employeeDates as $date) {
            if (isset($occupied[$date->toDateString()])) {
                continue;
            }

            $schedule = $this->scheduleFor($employee, $date);

            if (! $schedule->isWorkday($date)) {
                continue;
            }

            // Rekap adalah data turunan; dibangun ulang di bawah dari log dan pengajuan.
            RekapPresensi::query()
                ->where('karyawan_id', $employee->id)
                ->whereDate('tanggal_presensi', $date->toDateString())
                ->delete();

            match ($this->fate($employee, $date, $profile)) {
                'izin' => $this->seedIzin($employee, $date),
                'cuti' => $this->seedCuti($employee, $date),
                'hadir' => $this->seedHadir($employee, $date, $schedule, $profile),
                default => null, // Tanpa absensi: tanpa log, rekap Tidak-Hadir dibuat di bawah.
            };

            $this->recap->handle($employee->id, $date);
        }
    }

    /**
     * Menentukan tanggal mulai presensi berdasarkan tanggal pendaftaran karyawan,
     * dibatasi minimal pada awal jendela seeder dan maksimal hari ini.
     *
     * Sesuaikan nama kolom pendaftaran jika pada model Karyawan menggunakan nama lain
     * (misalnya `tanggal_bergabung` atau `tanggal_daftar`).
     */
    private function startDateFor(Karyawan $employee, CarbonImmutable $windowStart): ?CarbonImmutable
    {
        $today = $this->now->startOfDay();
        $rawRegisteredAt = $employee->tanggal_masuk
            ?? $employee->tanggal_bergabung
            ?? $employee->created_at;

        if ($rawRegisteredAt === null) {
            return $windowStart;
        }

        $registeredDate = CarbonImmutable::parse($rawRegisteredAt)
            ->setTimezone($this->now->getTimezone())
            ->startOfDay();

        if ($registeredDate->gt($today)) {
            return null;
        }

        return $registeredDate->gt($windowStart) ? $registeredDate : $windowStart;
    }

    /** @param  array<string, int>  $profile */
    private function fate(Karyawan $employee, CarbonImmutable $date, array $profile): string
    {
        $roll = $this->roll($employee, $date, 'nasib');
        $threshold = 0;

        foreach (['tanpa_absensi', 'izin', 'cuti'] as $fate) {
            $threshold += $profile[$fate];

            if ($roll < $threshold) {
                return $fate;
            }
        }

        return 'hadir';
    }

    /** @param  array<string, int>  $profile */
    private function seedHadir(
        Karyawan $employee,
        CarbonImmutable $date,
        JadwalKerja $schedule,
        array $profile,
    ): void {
        $isToday = $date->isSameDay($this->now);
        $start = $date->setTimeFromTimeString($schedule->jam_masuk);
        $end = $date->setTimeFromTimeString($schedule->jam_pulang);

        $isLate = $this->roll($employee, $date, 'terlambat') < $profile['terlambat'];
        $checkIn = $isLate
            ? $start->addMinutes($schedule->toleransi_terlambat + 5 + $this->roll($employee, $date, 'menit') % 40)
            : $start->subMinutes(2 + $date->day % 6);

        $overtimeEnd = $end->addHours(self::OVERTIME_HOURS);
        $hasOvertime = ! $isToday
            && $overtimeEnd->isSameDay($date)
            && $this->roll($employee, $date, 'lembur') < self::OVERTIME_CHANCE;

        $checkOut = $hasOvertime
            ? $overtimeEnd->addMinutes(1 + $date->day % 8)
            : $end->addMinutes(2 + $date->day % 9);

        // Lupa tap pulang: rekap menutupnya otomatis pada jam pulang jadwal.
        $forgotCheckout = ! $isToday
            && ! $hasOvertime
            && $this->roll($employee, $date, 'lupa') < self::FORGOT_CHECKOUT_CHANCE;

        // Hari ini belum tentu sudah masuk atau pulang.
        if ($isToday && $this->now->lt($checkIn)) {
            return;
        }

        $source = ($this->office !== null && $this->roll($employee, $date, 'sumber') % 2 === 0)
            ? SumberPresensi::MobileGps
            : SumberPresensi::IotFingerprint;

        $this->createLog($employee, $date, JenisPresensi::Masuk, $checkIn, $source);

        if (! $forgotCheckout && ! ($isToday && $this->now->lt($checkOut))) {
            $this->createLog($employee, $date, JenisPresensi::Keluar, $checkOut, $source);
        }

        if ($hasOvertime) {
            $this->seedOvertime($employee, $date, $end, $overtimeEnd);
        }
    }

    private function seedIzin(Karyawan $employee, CarbonImmutable $date): void
    {
        PengajuanIzin::updateOrCreate(
            $this->leaveKey($employee, $date),
            [
                'jenis_izin' => 'Sakit',
                'keterangan' => self::MARKER.' - izin sakit',
                ...$this->approved($date),
            ],
        );
    }

    private function seedCuti(Karyawan $employee, CarbonImmutable $date): void
    {
        PengajuanCuti::updateOrCreate(
            $this->leaveKey($employee, $date),
            [
                'jenis_cuti' => 'Cuti Tahunan',
                'keterangan' => self::MARKER.' - cuti tahunan',
                ...$this->approved($date),
            ],
        );
    }

    private function seedOvertime(
        Karyawan $employee,
        CarbonImmutable $date,
        CarbonImmutable $start,
        CarbonImmutable $end,
    ): void {
        PengajuanLembur::updateOrCreate(
            [
                'karyawan_id' => $employee->id,
                'tanggal_lembur' => $date->toDateString(),
            ],
            [
                'jam_mulai' => $start->format('H:i:s'),
                'jam_selesai' => $end->format('H:i:s'),
                'alasan_lembur' => self::MARKER.' - lembur',
                ...$this->approved($date),
            ],
        );
    }

    /** @return array{karyawan_id: int, tanggal_mulai: string, tanggal_selesai: string} */
    private function leaveKey(Karyawan $employee, CarbonImmutable $date): array
    {
        return [
            'karyawan_id' => $employee->id,
            'tanggal_mulai' => $date->toDateString(),
            'tanggal_selesai' => $date->toDateString(),
        ];
    }

    /** @return array{status: string, diproses_pada: CarbonImmutable} */
    private function approved(CarbonImmutable $date): array
    {
        return [
            'status' => 'Disetujui',
            'diproses_pada' => $date->subDay()->setTime(9, 0),
        ];
    }

    private function createLog(
        Karyawan $employee,
        CarbonImmutable $date,
        JenisPresensi $jenis,
        CarbonImmutable $at,
        SumberPresensi $source,
    ): void {
        $office = $this->office;

        $attributes = [
            'uuid_presensi' => $this->seedUuid($employee->id, $date, $jenis),
            'karyawan_id' => $employee->id,
            'jenis_presensi' => $jenis,
            'sumber_presensi' => $source,
            'waktu_presensi' => $at,
        ];

        if (
            $source === SumberPresensi::MobileGps
            && $office?->latitude !== null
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

    /**
     * Tanggal yang sudah punya log atau izin/cuti disetujui di luar seeder ini
     * (dipanggil setelah data seeder dihapus), supaya tidak ditimpa atau dobel.
     *
     * @param  list<CarbonImmutable>  $dates
     * @return array<string, int> tanggal (Y-m-d) => indeks
     */
    private function occupiedDates(Karyawan $employee, array $dates): array
    {
        $from = $dates[0];
        $to = end($dates);

        $logDays = LogPresensi::query()
            ->where('karyawan_id', $employee->id)
            ->whereBetween('waktu_presensi', [$from->startOfDay(), $to->endOfDay()])
            ->pluck('waktu_presensi')
            ->map(static fn (CarbonInterface $at): string => $at->toDateString());

        $leaveDays = collect([PengajuanIzin::class, PengajuanCuti::class])
            ->flatMap(fn (string $model): Collection => $model::query()
                ->where('karyawan_id', $employee->id)
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_mulai', '<=', $to->toDateString())
                ->whereDate('tanggal_selesai', '>=', $from->toDateString())
                ->get(['tanggal_mulai', 'tanggal_selesai'])
                ->flatMap(static fn ($leave): Collection => collect(
                    CarbonPeriod::create($leave->tanggal_mulai, $leave->tanggal_selesai),
                )->map(static fn (CarbonInterface $day): string => $day->toDateString())));

        return $logDays->merge($leaveDays)->flip()->all();
    }

    /**
     * @param  Collection<int, Karyawan>  $employees
     * @param  list<CarbonImmutable>  $dates
     */
    private function clearSeededData(Collection $employees, array $dates): void
    {
        foreach ([
            PengajuanIzin::class => 'keterangan',
            PengajuanCuti::class => 'keterangan',
            PengajuanLembur::class => 'alasan_lembur',
        ] as $model => $column) {
            $model::query()->where($column, 'like', self::MARKER.'%')->delete();
        }

        // Rekap izin/cuti dari versi seeder lama.
        RekapPresensi::query()->where('catatan', self::MARKER)->delete();

        $jenis = [JenisPresensi::Masuk, JenisPresensi::Keluar];

        $employees
            ->flatMap(fn (Karyawan $employee): array => array_map(
                fn (array $pair): string => $this->seedUuid($employee->id, $pair[0], $pair[1]),
                $this->combinations($dates, $jenis),
            ))
            ->chunk(500)
            ->each(static fn (Collection $uuids) => LogPresensi::query()
                ->whereIn('uuid_presensi', $uuids->all())
                ->delete());
    }

    /**
     * @param  list<CarbonImmutable>  $dates
     * @param  list<JenisPresensi>  $jenis
     * @return list<array{0: CarbonImmutable, 1: JenisPresensi}>
     */
    private function combinations(array $dates, array $jenis): array
    {
        $pairs = [];

        foreach ($dates as $date) {
            foreach ($jenis as $item) {
                $pairs[] = [$date, $item];
            }
        }

        return $pairs;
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

    /** Angka 0-99 yang tetap untuk kombinasi karyawan, tanggal, dan keperluan. */
    private function roll(Karyawan $employee, CarbonImmutable $date, string $purpose): int
    {
        return crc32("{$employee->id}:{$date->toDateString()}:{$purpose}") % 100;
    }

    private function seedUuid(int $employeeId, CarbonImmutable $date, JenisPresensi $jenis): string
    {
        return Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            "sistem-absensi:attendance-history:{$employeeId}:{$date->toDateString()}:{$jenis->value}",
        )->toString();
    }

    /** @return list<CarbonImmutable> Setiap tanggal dari awal jendela sampai hari ini. */
    private function dates(): array
    {
        $dates = [];
        $today = $this->now->startOfDay();

        for (
            $date = $this->now->subMonthsNoOverflow(self::MONTHS - 1)->startOfMonth();
            $date->lte($today);
            $date = $date->addDay()
        ) {
            $dates[] = $date;
        }

        return $dates;
    }
}