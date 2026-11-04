<?php

namespace App\Http\Requests\Api\Device;

use Illuminate\Foundation\Http\FormRequest;

class CompleteEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autentikasi sudah ditangani VerifyDeviceKey.
    }

    public function rules(): array
    {
        return [
            // Base64 dari template sensor (R307/AS608 sekitar 512 byte).
            'template' => ['required', 'string', 'max:6000'],
            'format_template' => ['nullable', 'string', 'max:50'],
            'model_sensor' => ['nullable', 'string', 'max:50'],
            'versi_firmware' => ['nullable', 'string', 'max:30'],
        ];
    }
}