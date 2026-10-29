<?php

namespace App\Support\Employees;

use Illuminate\Validation\Rules\Password;

final class EmployeeRegistrationRules
{
    public static function biodata(): array
    {
        return [
            'form.name' => ['required', 'string', 'min:2', 'max:150'],
            'form.gender' => ['required', 'in:Laki-laki,Perempuan'],
            'form.phone' => ['required', 'regex:/^8[0-9]{8,12}$/'],
            'form.position' => ['required', 'string', 'max:150'],
            'form.address' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public static function account(): array
    {
        return [
            'accountEmail' => ['required', 'email:rfc', 'max:255'],
            // Batas kapasitas fisik sensor harus diverifikasi di backend/perangkat.
            'fingerprintSlot' => ['required', 'regex:/^[1-9][0-9]{0,9}$/'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'passwordConfirmation' => ['required', 'same:password'],
        ];
    }

    public static function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'form.phone.regex' => 'Masukkan nomor WhatsApp tanpa 0 atau +62.',
            'accountEmail.email' => 'Format email tidak valid.',
            'fingerprintSlot.regex' => 'ID-Slot harus berupa angka positif mulai dari 1 (maksimal 10 digit).',
            'passwordConfirmation.same' => 'Konfirmasi password tidak cocok.',
        ];
    }

    public static function attributes(): array
    {
        return [
            'form.name' => 'Nama lengkap',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor WhatsApp',
            'form.position' => 'Jabatan',
            'form.address' => 'Alamat lengkap',
            'accountEmail' => 'Email karyawan',
            'fingerprintSlot' => 'ID-Slot Fingerprint',
            'password' => 'Password',
            'passwordConfirmation' => 'Konfirmasi password',
        ];
    }

    public static function documentError(string $filename, int $size): ?string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (
            $filename === '' || mb_strlen($filename) > 255 ||
            ! in_array($extension, RegistrationSchema::DOCUMENT_EXTENSIONS, true)
        ) {
            return 'Gunakan file simulasi JPG atau PNG.';
        }

        if ($size <= 0 || $size > RegistrationSchema::MAX_DOCUMENT_BYTES) {
            return 'Ukuran file maksimal 2 MB.';
        }

        return null;
    }
}
