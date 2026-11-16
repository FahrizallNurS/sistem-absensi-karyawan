<?php

namespace App\Http\Requests\Api\Mobile\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:512'],
            'platform' => [
                Rule::requiredIf(! $this->isMethod('DELETE')),
                'nullable',
                Rule::in(['android', 'ios']),
            ],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}