<?php

namespace App\Http\Resources\Api\Mobile\Attendance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AttendanceHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'bulan' => $this['bulan'],
            'ringkasan' => [
                'hadir' => $this['ringkasan']['hadir'],
                'lembur' => $this['ringkasan']['lembur'],
                'izin' => $this['ringkasan']['izin'],
                'cuti' => $this['ringkasan']['cuti'],
                'tidak_hadir' => $this['ringkasan']['tidak_hadir'],
            ],
            'riwayat' => array_map(function ($item) {
                return [
                    'tanggal' => $item['tanggal'],
                    'status' => $item['status'],
                    'is_lembur' => $item['is_lembur'],
                    'waktu_masuk' => $item['waktu_masuk'],
                    'waktu_keluar' => $item['waktu_keluar'],
                    'menit_terlambat' => $item['menit_terlambat'] ?? 0,
                ];
            }, $this['riwayat']),
        ];
    }
}