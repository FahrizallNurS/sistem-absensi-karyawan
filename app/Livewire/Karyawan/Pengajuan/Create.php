<?php

namespace App\Livewire\Karyawan\Pengajuan;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::karyawan', [
    'title' => 'Buat Pengajuan',
])]
class Create extends Component
{
    #[Url]
    public string $jenis = 'cuti';

    public function mount(): void
    {
        if (! in_array($this->jenis, ['izin', 'cuti', 'lembur', 'reimbursement'], true)) {
            $this->jenis = 'cuti';
        }
    }

    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.create');
    }
}