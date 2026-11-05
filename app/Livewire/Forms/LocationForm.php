<?php

namespace App\Livewire\Forms;

use App\Models\LokasiKantor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Field form memakai nama kolom lokasi_kantor agar tidak perlu pemetaan.
 * locationId disimpan terpisah sebagai penanda mode edit.
 */
class LocationForm extends Form
{
    #[Locked]
    public ?int $locationId = null;

    public string $nama_kantor = '';

    public string $alamat = '';

    // Input number mengirim string dan bisa kosong, maka tidak di-type int.
    public string|int|null $radius_meter = LokasiKantor::RADIUS_DEFAULT;

    public string|float|null $latitude = null;

    public string|float|null $longitude = null;

    public function setLocation(LokasiKantor $location): void
    {
        $this->locationId = $location->getKey();
        $this->nama_kantor = $location->nama_kantor;
        $this->alamat = $location->alamat ?? '';
        $this->radius_meter = $location->radius_meter
            ?? LokasiKantor::RADIUS_DEFAULT;
        $this->latitude = $location->latitude === null
            ? null
            : (float) $location->latitude;
        $this->longitude = $location->longitude === null
            ? null
            : (float) $location->longitude;
    }

    public function save(): LokasiKantor
    {
        // Dirapikan sebelum validasi agar cek panjang dan keunikan akurat.
        $this->nama_kantor = trim($this->nama_kantor);
        $this->alamat = trim($this->alamat);

        $this->validate();

        $attributes = $this->only([
            'nama_kantor',
            'alamat',
            'latitude',
            'longitude',
            'radius_meter',
        ]);
        $attributes['latitude'] = (float) $attributes['latitude'];
        $attributes['longitude'] = (float) $attributes['longitude'];
        $attributes['radius_meter'] = (int) $attributes['radius_meter'];

        $location = $this->locationId === null
            ? new LokasiKantor
            : LokasiKantor::query()->findOrFail($this->locationId);

        $location->fill($attributes);
        $location->save();

        return $location;
    }

    protected function rules(): array
    {
        return [
            'nama_kantor' => [
                'required',
                'string',
                'min:'.LokasiKantor::NAMA_MIN_LENGTH,
                'max:'.LokasiKantor::NAMA_MAX_LENGTH,
                // Lokasi yang sudah dihapus tidak menghalangi nama yang sama.
                Rule::unique(LokasiKantor::class, 'nama_kantor')
                    ->ignore($this->locationId)
                    ->withoutTrashed(),
            ],
            'alamat' => [
                'required',
                'string',
                'min:'.LokasiKantor::ALAMAT_MIN_LENGTH,
                'max:'.LokasiKantor::ALAMAT_MAX_LENGTH,
            ],
            'radius_meter' => [
                'required',
                'integer',
                'min:'.LokasiKantor::RADIUS_MIN,
                'max:'.LokasiKantor::RADIUS_MAX,
            ],
            'latitude' => [
                'required',
                'numeric',
                'between:'.LokasiKantor::LATITUDE_MIN.','.LokasiKantor::LATITUDE_MAX,
            ],
            'longitude' => [
                'required',
                'numeric',
                'between:'.LokasiKantor::LONGITUDE_MIN.','.LokasiKantor::LONGITUDE_MAX,
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama_kantor.unique' => 'Nama kantor sudah digunakan.',
            'latitude.required' => 'Tentukan titik lokasi pada peta.',
            'longitude.required' => 'Tentukan titik lokasi pada peta.',
            'latitude.between' => 'Koordinat lintang harus antara -90 dan 90.',
            'longitude.between' => 'Koordinat bujur harus antara -180 dan 180.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'nama_kantor' => 'nama kantor',
            'alamat' => 'alamat kantor',
            'radius_meter' => 'radius presensi',
            'latitude' => 'koordinat lintang',
            'longitude' => 'koordinat bujur',
        ];
    }
}
