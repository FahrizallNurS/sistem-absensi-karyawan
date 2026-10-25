<?php

namespace App\Livewire\Admin\Presensi;

use App\Support\Mock\OfficeLocationData;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Lokasi Kantor | Presensi Pintar',
])]
class Locations extends Component
{
    public bool $isActivationDialogOpen = false;

    #[Locked]
    public ?int $pendingActivationId = null;

    public ?string $notice = null;

    public function requestActivation(int $id): void
    {
        $location = OfficeLocationData::find($id);

        abort_if($location === null, 404);

        if ($location['is_active']) {
            return;
        }

        $this->notice = null;
        $this->pendingActivationId = $id;
        $this->isActivationDialogOpen = true;
    }

    public function cancelActivation(): void
    {
        $this->pendingActivationId = null;
        $this->isActivationDialogOpen = false;
    }

    public function confirmActivation(): void
    {
        if (
            ! $this->isActivationDialogOpen
            || $this->pendingActivationId === null
        ) {
            return;
        }

        $location = OfficeLocationData::find(
            $this->pendingActivationId
        );

        abort_if($location === null, 404);

        OfficeLocationData::activate(
            $this->pendingActivationId
        );

        $this->cancelActivation();

        $this->notice = 'Lokasi aktif kini ' . $location['name']
            . '. Perubahan hanya berlaku pada session simulasi.';
    }

    public function render(): View
    {
        return view('livewire.admin.presensi.locations', [
            'locations' => OfficeLocationData::all(),
            'activeLocation' => OfficeLocationData::active(),
            'pendingLocation' => $this->pendingActivationId === null
                ? null
                : OfficeLocationData::find(
                    $this->pendingActivationId
                ),
        ]);
    }
}
