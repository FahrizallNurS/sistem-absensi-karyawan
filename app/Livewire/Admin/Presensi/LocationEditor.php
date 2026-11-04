<?php

namespace App\Livewire\Admin\Presensi;

use App\Livewire\Forms\LocationForm;
use App\Models\LokasiKantor;
use App\Services\Geocoding\NominatimReverseGeocoder;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Form Lokasi Kantor | Presensi Pintar',
])]
class LocationEditor extends Component
{
    public LocationForm $form;

    #[Locked]
    public ?string $autoFilledAddress = null;

    private NominatimReverseGeocoder $geocoder;

    public function boot(NominatimReverseGeocoder $geocoder): void
    {
        $this->geocoder = $geocoder;
    }

    public function mount(?int $location = null): void
    {
        if ($location !== null) {
            // 404 otomatis bila tidak ada atau sudah dihapus (soft delete).
            $this->form->setLocation(LokasiKantor::findOrFail($location));
        }
    }

    public function updateCoordinates(float $latitude, float $longitude): void
    {
        if (
            ! is_finite($latitude)
            || ! is_finite($longitude)
            || $latitude < LokasiKantor::LATITUDE_MIN
            || $latitude > LokasiKantor::LATITUDE_MAX
            || $longitude < LokasiKantor::LONGITUDE_MIN
            || $longitude > LokasiKantor::LONGITUDE_MAX
        ) {
            return;
        }

        $this->form->latitude = round($latitude, 7);
        $this->form->longitude = round($longitude, 7);

        $addressIsEmpty = trim($this->form->alamat) === '';
        $addressIsAutoFilled = $this->form->alamat === $this->autoFilledAddress;

        if ($addressIsEmpty || $addressIsAutoFilled) {
            $address = $this->geocoder->addressFor(
                $this->form->latitude,
                $this->form->longitude,
            );

            if ($address !== null) {
                $this->form->alamat = $address;
                $this->autoFilledAddress = $address;
                $this->resetValidation('form.alamat');
            }
        }

        $this->resetValidation(['form.latitude', 'form.longitude']);
    }

    public function save(): void
    {
        $location = $this->form->save();

        session()->flash(
            'office_notice',
            $location->wasRecentlyCreated
                ? 'Lokasi kantor berhasil ditambahkan.'
                : 'Perubahan lokasi kantor berhasil disimpan.'
        );

        $this->redirectRoute('admin.presensi.locations');
    }

    public function render(): View
    {
        $location = $this->form->locationId === null
            ? null
            : LokasiKantor::query()->find($this->form->locationId);

        return view('livewire.admin.presensi.location-editor', [
            'isEditing' => $location !== null,
            'coordinates' => [
                'latitude' => $this->form->latitude,
                'longitude' => $this->form->longitude,
            ],
            'radius' => $this->form->radius_meter,
        ]);
    }
}
