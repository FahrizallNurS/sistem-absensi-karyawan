<?php

namespace App\Http\Requests\Api\Mobile\Attendance;

use App\Enums\JenisPresensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreMobileAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('jenis_presensi')) {
            $jenis = strtolower(trim((string) $this->input('jenis_presensi')));

            $this->merge([
                'jenis_presensi' => match ($jenis) {
                    'masuk' => JenisPresensi::Masuk->value,
                    'keluar' => JenisPresensi::Keluar->value,
                    default => $this->input('jenis_presensi'),
                },
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'uuid_presensi' => ['required', 'uuid'],
            'jenis_presensi' => ['required', Rule::enum(JenisPresensi::class)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['required', 'numeric', 'between:0,10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'uuid_presensi.required' => 'Kode presensi wajib dikirim.',
            'uuid_presensi.uuid' => 'Kode presensi tidak valid.',
            'jenis_presensi.required' => 'Jenis presensi wajib diisi.',
            'jenis_presensi.enum' => 'Jenis presensi harus Masuk atau Keluar.',
            'latitude.required' => 'Koordinat latitude wajib dikirim.',
            'latitude.numeric' => 'Koordinat latitude tidak valid.',
            'latitude.between' => 'Koordinat latitude tidak valid.',
            'longitude.required' => 'Koordinat longitude wajib dikirim.',
            'longitude.numeric' => 'Koordinat longitude tidak valid.',
            'longitude.between' => 'Koordinat longitude tidak valid.',
            'accuracy_m.required' => 'Akurasi GPS wajib dikirim.',
            'accuracy_m.numeric' => 'Akurasi GPS tidak valid.',
            'accuracy_m.between' => 'Akurasi GPS tidak valid.',
        ];
    }

    public function jenisPresensi(): JenisPresensi
    {
        return JenisPresensi::from($this->validated('jenis_presensi'));
    }
}
