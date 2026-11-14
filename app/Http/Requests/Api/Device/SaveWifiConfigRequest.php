<?php

namespace App\Http\Requests\Api\Device;

use App\Exceptions\Device\DeviceException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SaveWifiConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autentikasi sudah ditangani VerifyDeviceKey.
    }

    public function rules(): array
    {
        return [
            'ssid' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (strlen($value) > 32) {
                        $fail('SSID maksimal 32 byte.');
                    }
                },
            ],
            'password' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $length = strlen($value);

                    if ($length < 8 || $length > 63) {
                        $fail('Password WiFi harus 8 sampai 63 byte, atau dikosongkan untuk jaringan terbuka.');
                    }
                },
            ],
        ];
    }


    protected function failedValidation(Validator $validator): void
    {
        throw DeviceException::validationFailed($validator->errors()->toArray());
    }
}