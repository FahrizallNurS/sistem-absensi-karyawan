<?php

namespace App\Actions\Attendance;

use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Attendance\PunchSources;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class GetAttendanceHistoryAction
{
    public function __construct(
        private readonly PunchSources $punchSources,
    ) {}

    public function execute(User $user, ?string $month = null): array
    {
        $karyawan = $user->karyawan;

        if (!$karyawan) {
            return [
                'has_karyawan' => false,
                'message' => 'Akun Anda tidak terdaftar sebagai data karyawan.',
            ];
        }

        $targetMonth = $month ? Carbon::createFromFormat('Y-m', $month) : now();
        $startDate = $targetMonth->copy()->startOfMonth();
        $endDate = $targetMonth->copy()->endOfMonth();

        // 1. Ambil Rekap Presensi bulan ini
        $rekapList = RekapPresensi::query()
            ->where('karyawan_id', $karyawan->id)
            ->whereBetween('tanggal_presensi', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get()
            ->keyBy(fn ($item) => $item->tanggal_presensi->format('Y-m-d'));

        // Ambil sumber/metode presensi (mobile, iot, website, system) per tanggal
        $sourcesByDate = $this->punchSources->between(
            [$karyawan->id],
            $startDate,
            $endDate,
        )[$karyawan->id] ?? [];

        // 2. Ambil pengajuan lembur yang Disetujui beserta durasi menitnya
        $approvedLembur = PengajuanLembur::query()
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'Disetujui')
            ->whereBetween('tanggal_lembur', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get();

        $lemburMinutesByDate = [];
        foreach ($approvedLembur as $lembur) {
            $dateStr = $lembur->tanggal_lembur->format('Y-m-d');
            $lemburMinutesByDate[$dateStr] = ($lemburMinutesByDate[$dateStr] ?? 0)
                + $lembur->overtimeWindow()->durationMinutes();
        }

        // 3. Ambil pengajuan izin yang Disetujui
        $approvedIzin = PengajuanIzin::query()
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'Disetujui')
            ->where('tanggal_mulai', '<=', $endDate->format('Y-m-d'))
            ->where('tanggal_selesai', '>=', $startDate->format('Y-m-d'))
            ->get();

        // 4. Ambil pengajuan cuti yang Disetujui
        $approvedCuti = PengajuanCuti::query()
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'Disetujui')
            ->where('tanggal_mulai', '<=', $endDate->format('Y-m-d'))
            ->where('tanggal_selesai', '>=', $startDate->format('Y-m-d'))
            ->get();

        $itemsMap = collect();
        $keteranganIzin = [];
        $keteranganCuti = [];

        // Olah data dari Rekap Presensi
        foreach ($rekapList as $dateStr => $rekap) {
            $carbonDate = Carbon::parse($dateStr)->startOfDay();
            if ($carbonDate->isSunday()) {
                continue;
            }

            $dateKey = $carbonDate->toDateString();
            $daySources = $sourcesByDate[$dateKey] ?? [];
            $menitLembur = $lemburMinutesByDate[$dateKey] ?? 0;

            $itemsMap->put($dateKey, [
                'tanggal' => $dateKey,
                'status' => $rekap->status_kehadiran,
                'is_lembur' => isset($lemburMinutesByDate[$dateKey]),
                'menit_lembur' => $menitLembur,
                'durasi_lembur' => $this->formatDurationLabel($menitLembur),
                'waktu_masuk' => $rekap->waktu_masuk ? Carbon::parse($rekap->waktu_masuk)->format('H:i') : null,
                'waktu_keluar' => $rekap->waktu_keluar ? Carbon::parse($rekap->waktu_keluar)->format('H:i') : null,
                'sumber_masuk' => $daySources['in'] ?? null,
                'sumber_keluar' => $daySources['out'] ?? null,
                'menit_terlambat' => $rekap->menit_terlambat ?? 0,
                'keterangan' => $rekap->catatan,
            ]);
        }

        // Olah data dari Pengajuan Izin
        foreach ($approvedIzin as $izin) {
            $period = CarbonPeriod::create($izin->tanggal_mulai, $izin->tanggal_selesai);
            foreach ($period as $date) {
                if ($date->lt($startDate) || $date->gt($endDate) || $date->isSunday()) {
                    continue;
                }
                $dateStr = $date->format('Y-m-d');
                $keteranganIzin[$dateStr] = $izin->keterangan;

                if (!$itemsMap->has($dateStr)) {
                    $menitLembur = $lemburMinutesByDate[$dateStr] ?? 0;
                    $itemsMap->put($dateStr, [
                        'tanggal' => $dateStr,
                        'status' => 'Izin',
                        'is_lembur' => isset($lemburMinutesByDate[$dateStr]),
                        'menit_lembur' => $menitLembur,
                        'durasi_lembur' => $this->formatDurationLabel($menitLembur),
                        'waktu_masuk' => null,
                        'waktu_keluar' => null,
                        'sumber_masuk' => null,
                        'sumber_keluar' => null,
                        'menit_terlambat' => 0,
                    ]);
                }
            }
        }

        // Olah data dari Pengajuan Cuti
        foreach ($approvedCuti as $cuti) {
            $period = CarbonPeriod::create($cuti->tanggal_mulai, $cuti->tanggal_selesai);
            foreach ($period as $date) {
                if ($date->lt($startDate) || $date->gt($endDate) || $date->isSunday()) {
                    continue;
                }
                $dateStr = $date->format('Y-m-d');
                $keteranganCuti[$dateStr] = $cuti->keterangan;

                if (!$itemsMap->has($dateStr)) {
                    $menitLembur = $lemburMinutesByDate[$dateStr] ?? 0;
                    $itemsMap->put($dateStr, [
                        'tanggal' => $dateStr,
                        'status' => 'Cuti',
                        'is_lembur' => isset($lemburMinutesByDate[$dateStr]),
                        'menit_lembur' => $menitLembur,
                        'durasi_lembur' => $this->formatDurationLabel($menitLembur),
                        'waktu_masuk' => null,
                        'waktu_keluar' => null,
                        'sumber_masuk' => null,
                        'sumber_keluar' => null,
                        'menit_terlambat' => 0,
                    ]);
                }
            }
        }

        $itemsMap = $itemsMap->map(function (array $item) use ($keteranganIzin, $keteranganCuti): array {
            $dariPengajuan = match ($item['status']) {
                'Izin' => $keteranganIzin[$item['tanggal']] ?? null,
                'Cuti' => $keteranganCuti[$item['tanggal']] ?? null,
                default => null,
            };

            $item['keterangan'] = filled($dariPengajuan)
                ? $dariPengajuan
                : ($item['keterangan'] ?? null);

            return $item;
        });

        $sortedItems = $itemsMap->sortByDesc('tanggal')->values();

        return [
            'has_karyawan' => true,
            'bulan' => $targetMonth->format('Y-m'),
            'ringkasan' => [
                'hadir' => $sortedItems->where('status', 'Hadir')->count(),
                'lembur' => count($lemburMinutesByDate),
                'izin' => $sortedItems->where('status', 'Izin')->count(),
                'cuti' => $sortedItems->where('status', 'Cuti')->count(),
                'tidak_hadir' => $sortedItems->where('status', 'Tidak-Hadir')->count(),
            ],
            'riwayat' => $sortedItems->all(),
        ];
    }

    private function formatDurationLabel(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return implode(' ', array_filter([
            $hours > 0 ? "{$hours} jam" : null,
            $remainder > 0 ? "{$remainder} menit" : null,
        ]));
    }
}