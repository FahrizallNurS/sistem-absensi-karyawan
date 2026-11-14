<?php

namespace App\Http\Requests\Api\Mobile\Attendance;

use Illuminate\Foundation\Http\FormRequest;

final class CheckAttendanceLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['required', 'numeric', 'between:0,10000'],
        ];
    }

    public function messages(): array
    {
        return [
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
}
