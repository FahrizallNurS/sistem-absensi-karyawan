<?php

namespace App\Http\Requests\Api\Mobile\Profile;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

final class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Sudah dijaga middleware auth:sanctum + EnsureMobileAccess.
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'bail',
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! Hash::check((string) $value, (string) $this->user()->password)) {
                        $fail('Password saat ini tidak sesuai.');
                    }
                },
            ],

            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'max:72', // bcrypt hanya membaca 72 karakter pertama
                'confirmed', // mencari field password_confirmation
                'different:current_password',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $value = (string) $value;

                    if (
                        ! preg_match('/\p{Lu}/u', $value)
                        || ! preg_match('/\p{Ll}/u', $value)
                        || ! preg_match('/\d/', $value)
                    ) {
                        $fail('Password baru harus mengandung huruf besar, huruf kecil, dan angka.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.string' => 'Password saat ini tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.string' => 'Password baru tidak valid.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.max' => 'Password baru maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Password baru tidak boleh sama dengan password saat ini.',
        ];
    }
}