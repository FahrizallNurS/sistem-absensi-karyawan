<?php

namespace App\Livewire\Karyawan\Riwayat;

use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Riwayat & Rekap: pembungkus dua tab.
 * Isi tiap tab ada di komponen sendiri (Presensi dan Pengajuan).
 */
#[Layout('layouts.karyawan', [
    'title' => 'Riwayat & Rekap',
])]
class Index extends Component
{
    public const TABS = [
        'presensi' => 'Riwayat Presensi',
        'pengajuan' => 'Riwayat Pengajuan',
    ];

    #[Url(except: 'presensi')]
    public string $tab = 'presensi';

    public function mount(): void
    {
        // Nilai dari URL bisa diubah manual.
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'presensi';
        }
    }

    public function render(): View
    {
        return view('livewire.karyawan.riwayat.index', [
            'tabs' => self::TABS,
            'formattedDate' => CarbonImmutable::now(config('attendance.mobile.timezone'))
                ->locale('id')
                ->translatedFormat('l, d F Y'),
        ]);
    }
}