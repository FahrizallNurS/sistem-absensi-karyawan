<?php

namespace App\Support\Employees;

use App\Models\RegistrasiBiometrik;
use App\Models\User;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class EmployeeRegistrationRules
{
    public static function biodata(): array
    {
        return [
            'form.name' => [
                'required',
                'string',
                'min:2',
                'max:'.RegistrationSchema::MAX_LENGTH['name'],
            ],

            'form.gender' => [
                'required',
                Rule::in(array_keys(RegistrationSchema::GENDERS)),
            ],

            'form.phone' => [
                'nullable',
                'regex:/^8[0-9]{8,12}$/',
            ],

            'form.position' => [
                'required',
                'string',
                'max:'.RegistrationSchema::MAX_LENGTH['position'],
            ],

            'form.address' => [
                'nullable',
                'string',
                'max:'.RegistrationSchema::MAX_LENGTH['address'],
            ],
        ];
    }

    public static function account(): array
    {
        return [
            'accountEmail' => [
                'required',
                'email:rfc',
                'max:'.RegistrationSchema::MAX_LENGTH['email'],
                Rule::unique(User::class, 'email'),
            ],

            'fingerprintSlot' => [
                'bail',
                'required',
                // Tepat 3 digit angka, contoh: 001, 027, 127.
                'regex:/^[0-9]{'.RegistrationSchema::SLOT_DIGITS.'}$/',
                'numeric',
                'between:'.RegistrationSchema::SLOT_MIN.','.RegistrationSchema::SLOT_MAX,
                // Dibandingkan sebagai integer, sehingga "001" dan "1" dianggap sama.
                function (string $attribute, mixed $value, Closure $fail): void {
                    $exists = RegistrasiBiometrik::query()
                        ->where('slot_fingerprint', (int) $value)
                        ->exists();

                    if ($exists) {
                        $fail('ID-Slot Fingerprint sudah digunakan karyawan lain.');
                    }
                },
            ],

            'password' => [
                'required',
                'string',
                Password::min(8)->letters()->numbers(),
            ],

            'passwordConfirmation' => [
                'required',
                'same:password',
            ],
        ];
    }

    /**
     * Aturan dokumen.
     *
     * $required = false:
     * Digunakan ketika file baru dipilih dan hanya perlu memeriksa format.
     *
     * $required = true:
     * Digunakan ketika pengguna melanjutkan atau melakukan finalisasi.
     */
    public static function document(string $type, bool $required = false): array
    {
        $definition = RegistrationSchema::document($type);

        return [
            ...($required ? ['required'] : []),
            'file',
            'mimes:'.implode(',', $definition['extensions']),
            'max:'.$definition['max_kb'],
        ];
    }

    public static function messages(): array
    {
        $min = RegistrationSchema::formatSlot(RegistrationSchema::SLOT_MIN);
        $max = RegistrationSchema::formatSlot(RegistrationSchema::SLOT_MAX);

        return [
            'required' => ':attribute wajib diisi.',

            'file' => ':attribute harus berupa file yang valid.',

            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',

            'in' => ':attribute tidak valid.',
            'unique' => ':attribute sudah digunakan.',

            'mimes' => ':attribute harus berformat :values.',
            'max.file' => 'Ukuran :attribute maksimal :max KB.',

            'form.phone.regex' => 'Masukkan nomor WhatsApp tanpa 0 atau +62.',

            'accountEmail.email' => 'Format email tidak valid.',

            'fingerprintSlot.regex' => 'ID-Slot harus '.RegistrationSchema::SLOT_DIGITS
                .' digit angka, contoh: '.$min.'.',
            'fingerprintSlot.numeric' => 'ID-Slot harus berupa angka.',
            'fingerprintSlot.between' => 'ID-Slot harus antara '.$min.' dan '.$max.'.',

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

            'profilePhoto' => RegistrationSchema::DOCUMENTS['pasfoto']['label'],
            'ktpPhoto' => RegistrationSchema::DOCUMENTS['ktp']['label'],
            'kkPhoto' => RegistrationSchema::DOCUMENTS['kk']['label'],
        ];
    }
}