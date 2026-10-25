<?php

namespace App\Livewire\Admin\Presensi;

use App\Support\Mock\OfficeLocationData;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Form Lokasi Kantor | Presensi Pintar',
])]
class LocationEditor extends Component
{
    #[Locked]
    public ?int $locationId = null;

    public array $form = [
        'name' => '',
        'address' => '',
        'radius_meters' => 100,
    ];

    public function mount(?int $location = null): void
    {
        if ($location === null) {
            return;
        }

        $office = OfficeLocationData::find($location);
        abort_if($office === null, 404);

        $this->locationId = $location;

        $this->form = [
            'name' => $office['name'],
            'address' => $office['address'],
            'radius_meters' => $office['radius_meters'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate([
            'form.name' => [
                'required', 'string', 'min:2', 'max:120',
            ],
            'form.address' => [
                'required', 'string', 'min:10', 'max:500',
            ],
            'form.radius_meters' => [
                'required', 'integer', 'min:10', 'max:5000',
            ],
        ], [], [
            'form.name' => 'nama kantor',
            'form.address' => 'alamat kantor',
            'form.radius_meters' => 'radius presensi',
        ])['form'];

        $name = trim($validated['name']);

        if (OfficeLocationData::nameExists(
            $name,
            $this->locationId
        )) {
            $this->addError(
                'form.name',
                'Nama kantor sudah digunakan.'
            );

            return;
        }

        $existing = $this->locationId === null
            ? null
            : OfficeLocationData::find($this->locationId);

        abort_if(
            $this->locationId !== null && $existing === null,
            404
        );

        OfficeLocationData::save($this->locationId, [
            'name' => $name,
            'address' => trim($validated['address']),
            'radius_meters' => (int) $validated['radius_meters'],

            // Belum ada pemilihan koordinat pada peta dummy.
            'latitude' => $existing['latitude'] ?? null,
            'longitude' => $existing['longitude'] ?? null,
        ]);

        session()->flash(
            'office_notice',
            $this->locationId === null
                ? 'Lokasi kantor berhasil ditambahkan (simulasi).'
                : 'Perubahan lokasi kantor berhasil disimpan (simulasi).'
        );

        $this->redirectRoute('admin.presensi.locations');
    }

    public function render(): View
    {
        $existing = $this->locationId === null
            ? null
            : OfficeLocationData::find($this->locationId);

        return view(
            'livewire.admin.presensi.location-editor',
            [
                'isEditing' => $this->locationId !== null,
                'coordinates' => [
                    'latitude' => $existing['latitude'] ?? null,
                    'longitude' => $existing['longitude'] ?? null,
                ],
            ]
        );
    }
}
