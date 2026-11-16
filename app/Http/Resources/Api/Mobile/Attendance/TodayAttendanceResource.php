<?php

namespace App\Http\Resources\Api\Mobile\Attendance;

use App\Support\Attendance\AttendanceDay;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TodayAttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var AttendanceDay $day */
        $day = $this->resource;

        return [
            'tanggal' => $day->date->toDateString(),
            'nama' => $day->karyawan->user->nama,
            'jadwal' => [
                'id' => $day->schedule->id,
                'nama' => $day->schedule->nama_jadwal,
                'jam_masuk' => substr($day->schedule->jam_masuk, 0, 5),
                'jam_pulang' => substr($day->schedule->jam_pulang, 0, 5),
                'toleransi_terlambat' => $day->schedule->toleransi_terlambat,
            ],
            'kantor' => $day->office === null
                ? null
                : [
                    'id' => $day->office->id,
                    'nama' => $day->office->nama_kantor,
                    'latitude' => (float) $day->office->latitude,
                    'longitude' => (float) $day->office->longitude,
                    'radius_meter' => $day->office->radius_meter,
                ],
            'presensi' => [
                'sudah_masuk' => $day->hasCheckedIn(),
                'sudah_keluar' => $day->hasCheckedOut(),
                'waktu_masuk' => $day->checkIn?->waktu_presensi?->format('Y-m-d H:i:s'),
                'waktu_keluar' => $day->checkOut?->waktu_presensi?->format('Y-m-d H:i:s'),
                'menit_terlambat' => (int) ($day->recap?->menit_terlambat ?? 0),
                'status_kehadiran' => $day->recap?->status_kehadiran,
            ],
            'hari_kerja' => $day->isWorkday(),
            'boleh_presensi' => $day->canPunch,
            'aksi_berikutnya' => $day->nextAction()?->value,
            'presensi_selesai' => $day->isComplete(),
        ];
    }
}