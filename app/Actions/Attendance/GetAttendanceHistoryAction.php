<?php

namespace App\Actions\Attendance;

use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class GetAttendanceHistoryAction
{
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

        // Ambil Rekap Presensi bulan ini
        $rekapList = RekapPresensi::query()
            ->where('karyawan_id', $karyawan->id)
            ->whereBetween('tanggal_presensi', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get()
            ->keyBy(fn ($item) => $item->tanggal_presensi->format('Y-m-d'));

        // 2. Ambil pengajuan lembur yang Disetujui
        $lemburDates = PengajuanLembur::query()
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'Disetujui')
            ->whereBetween('tanggal_lembur', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->pluck('tanggal_lembur')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
            ->unique()
            ->values()
            ->toArray();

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

        // Keterangan pengajuan per tanggal (dipakai bila status harinya Izin / Cuti).
        $keteranganIzin = [];
        $keteranganCuti = [];

        // Olah data dari Rekap Presensi
        foreach ($rekapList as $dateStr => $rekap) {
            $carbonDate = Carbon::parse($dateStr)->startOfDay();
            if ($carbonDate->isSunday()) {
                continue; // Minggu diabaikan
            }

            $itemsMap->put($carbonDate->toDateString(), [
                'tanggal' => $carbonDate->toDateString(),
                'status' => $rekap->status_kehadiran,
                'is_lembur' => in_array($carbonDate->toDateString(), $lemburDates, true),
                'waktu_masuk' => $rekap->waktu_masuk ? Carbon::parse($rekap->waktu_masuk)->format('H:i') : null,
                'waktu_keluar' => $rekap->waktu_keluar ? Carbon::parse($rekap->waktu_keluar)->format('H:i') : null,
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
                    $itemsMap->put($dateStr, [
                        'tanggal' => $dateStr,
                        'status' => 'Izin',
                        'is_lembur' => in_array($dateStr, $lemburDates, true),
                        'waktu_masuk' => null,
                        'waktu_keluar' => null,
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
                    $itemsMap->put($dateStr, [
                        'tanggal' => $dateStr,
                        'status' => 'Cuti',
                        'is_lembur' => in_array($dateStr, $lemburDates, true),
                        'waktu_masuk' => null,
                        'waktu_keluar' => null,
                        'menit_terlambat' => 0,
                    ]);
                }
            }
        }

        // Tambahkan keterangan: Izin / Cuti memakai keterangan pengajuan,
        // status lain memakai catatan rekap presensi (bila ada).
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

        // Urutkan tanggal terbaru di atas (Descending)
        $sortedItems = $itemsMap->sortByDesc('tanggal')->values();

        // Hitung total ringkasan
        $totalHadir = $sortedItems->where('status', 'Hadir')->count();
        $totalIzin = $sortedItems->where('status', 'Izin')->count();
        $totalCuti = $sortedItems->where('status', 'Cuti')->count();
        $totalTidakHadir = $sortedItems->where('status', 'Tidak-Hadir')->count();
        $totalLembur = count($lemburDates);

        return [
            'has_karyawan' => true,
            'bulan' => $targetMonth->format('Y-m'),
            'ringkasan' => [
                'hadir' => $totalHadir,
                'lembur' => $totalLembur,
                'izin' => $totalIzin,
                'cuti' => $totalCuti,
                'tidak_hadir' => $totalTidakHadir,
            ],
            'riwayat' => $sortedItems->all(),
        ];
    }
}