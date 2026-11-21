<?php

namespace App\Livewire\Karyawan\Beranda;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.karyawan', [
    'title' => 'Beranda | Presensi Pintar',
])]
class Index extends Component
{
    public bool $showAttendanceModal = false;

    public string $attendanceStep = 'confirm'; // 'confirm' | 'success'

    public string $recordedTime = '';

    public function openAttendanceModal(): void
    {
        $this->attendanceStep = 'confirm';
        $this->showAttendanceModal = true;
    }

    public function closeAttendanceModal(): void
    {
        $this->showAttendanceModal = false;
        $this->attendanceStep = 'confirm';
    }

    public function confirmAttendance(string $timeWib = ''): void
    {
        $this->recordedTime = $timeWib !== ''
            ? $timeWib
            : CarbonImmutable::now('Asia/Jakarta')->format('H:i');
        $this->attendanceStep = 'success';
    }

    public function render(): View
    {
        $now = CarbonImmutable::now('Asia/Jakarta')->locale('id');
        $user = Auth::user();

        $greeting = match (true) {
            $now->hour < 11 => 'Selamat pagi',
            $now->hour < 15 => 'Selamat siang',
            $now->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $summary = [
            'masuk' => 18,
            'terlambat' => 2,
            'tanpa_absen' => 1,
        ];

        // Konfigurasi lokasi kantor siap disambungkan ke data backend/database
        $today = [
            'schedule_start' => '08.00',
            'schedule_end' => '17.00',
            'schedule_type' => 'Jadwal reguler',
            'work_days' => 'Senin – Jumat',
            'location' => 'Kantor pusat',
            'latitude' => -7.6298,
            'longitude' => 111.5239,
            'radius_meters' => 100,
            'device_active' => true,
            'clock_in' => '07.54',
            'clock_in_status' => 'Tepat waktu',
            'clock_out' => null,
            'clock_out_status' => 'Belum Presensi',
        ];

        $isClockOut = $today['clock_in'] !== null && $today['clock_out'] === null;

        $recentAttendances = [
            [
                'date_label' => 'Sabtu, 21 November',
                'is_today' => true,
                'clock_in' => '07.54',
                'clock_out' => null,
                'status' => 'Tepat waktu',
                'status_tone' => 'blue',
                'location' => 'Kantor pusat',
            ],
            [
                'date_label' => 'Jumat, 20 November',
                'is_today' => false,
                'clock_in' => '07.51',
                'clock_out' => '17.01',
                'status' => 'Tepat waktu',
                'status_tone' => 'blue',
                'location' => 'Kantor pusat',
            ],
            [
                'date_label' => 'Kamis, 19 November',
                'is_today' => false,
                'clock_in' => '07.52',
                'clock_out' => '17.02',
                'status' => 'Tepat waktu',
                'status_tone' => 'blue',
                'location' => 'Kantor pusat',
            ],
        ];

        return view('livewire.karyawan.beranda.index', [
            'greeting' => $greeting,
            'firstName' => explode(' ', trim($user?->nama ?? 'Karyawan'))[0],
            'formattedDate' => $now->translatedFormat('l, d F Y'),
            'shortDate' => $now->translatedFormat('d M Y'),
            'monthLabel' => $now->translatedFormat('F Y'),
            'summary' => $summary,
            'today' => $today,
            'isClockOut' => $isClockOut,
            'recentAttendances' => $recentAttendances,
        ]);
    }
}