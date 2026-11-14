<?php

namespace App\Http\Requests\Api\Device;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Firmware lama masih mengirim scanned_at. Field itu sengaja tidak punya
     * rule: tidak divalidasi, tidak muncul di validated(), dan tidak dipakai.
     */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'slot' => ['required', 'integer', 'between:1,65535'],
        ];
    }
}