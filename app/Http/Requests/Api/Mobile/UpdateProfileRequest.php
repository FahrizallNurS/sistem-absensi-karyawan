<?php

namespace App\Http\Requests\Api\Mobile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Sudah dijaga middleware auth:sanctum, jadi di sini cukup true.
        return true;
    }

    /**
     * Dijalankan SEBELUM validasi. Email dirapikan dulu supaya
     * "Budi@Mail.com " dan "budi@mail.com" dianggap sama saat cek unique.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => Str::lower(trim((string) $this->input('email'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [

            'nama' => ['required', 'string', 'max:100'],

            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],

            // Boleh kosong. Boleh diawali +, panjang 8-15 digit.
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9]{8,15}$/'],
            'alamat' => ['nullable', 'string', 'max:255'],

            // Ganti password bersifat opsional, tapi kalau diisi harus lengkap:
            // current_password + password + password_confirmation
            'current_password' => ['required_with:password', 'nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * Pesan error yang akan ditampilkan Flutter ke user.
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'no_hp.regex' => 'Nomor HP tidak valid. Contoh: 081234567890 atau +6281234567890.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'current_password.required_with' => 'Password saat ini wajib diisi untuk mengganti password.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Password baru tidak boleh sama dengan password saat ini.',
        ];
    }
}