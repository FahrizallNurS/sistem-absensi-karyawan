<?php

namespace App\Livewire\Admin\Rekap;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Rekap Lembur | Presensi Pintar',
])]
class Overtime extends Component
{
    public function render(): View
    {
        return view('livewire.admin.rekap.overtime');
    }
}
