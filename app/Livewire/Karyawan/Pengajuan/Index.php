<?php

namespace App\Livewire\Karyawan\Pengajuan;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::karyawan', [
    'title' => 'Pengajuan Saya',
])]
class Index extends Component
{
    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.index');
    }
}