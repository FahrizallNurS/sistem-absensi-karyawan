<?php

namespace App\Support\Employees;

use App\Models\RegistrasiBiometrik;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Satu-satunya sumber aturan validasi pendaftaran karyawan.
 * Batas nilai diambil dari RegistrationSchema agar sama dengan database.
 */
final class EmployeeRegistrationRules
{
    public static function biodata(): array
    {
        return [
            'form.name' => ['required', 'string', 'min:2', 'max:'.RegistrationSchema::MAX_LENGTH['name']],
            'form.gender' => ['required', Rule::in(array_keys(RegistrationSchema::GENDERS))],
            'form.phone' => ['nullable', 'regex:/^8[0-9]{8,12}$/'],
            'form.position' => ['required', 'string', 'max:'.RegistrationSchema::MAX_LENGTH['position']],
            'form.address' => ['nullable', 'string', 'max:'.RegistrationSchema::MAX_LENGTH['address']],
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
            // regex menolak "+5" dan "05"; integer + between menjaga rentang numerik.
            'fingerprintSlot' => [
                'required',
                'regex:/^[1-9][0-9]*$/',
                'integer',
                'between:'.RegistrationSchema::SLOT_MIN.','.RegistrationSchema::SLOT_MAX,
                Rule::unique(RegistrasiBiometrik::class, 'slot_fingerprint'),
            ],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'passwordConfirmation' => ['required', 'same:password'],
        ];
    }

    /**
     * Aturan format file untuk satu jenis dokumen. "mimes" memeriksa
     * tipe MIME hasil deteksi isi file, bukan sekadar ekstensi.
     * Kewajiban dokumen diperiksa terpisah pada langkah dokumen.
     */
    public static function document(string $type): array
    {
        $definition = RegistrationSchema::document($type);

        return [
            'file',
            'mimes:'.implode(',', $definition['extensions']),
            'max:'.$definition['max_kb'],
        ];
    }

    public static function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'in' => ':attribute tidak valid.',
            'unique' => ':attribute sudah digunakan.',
            'mimes' => ':attribute harus berformat :values.',
            'max.file' => 'Ukuran :attribute maksimal :max KB.',
            'form.phone.regex' => 'Masukkan nomor WhatsApp tanpa 0 atau +62.',
            'accountEmail.email' => 'Format email tidak valid.',
            'fingerprintSlot.regex' => 'ID-Slot harus berupa angka bulat positif.',
            'fingerprintSlot.integer' => 'ID-Slot harus berupa angka bulat positif.',
            'fingerprintSlot.between' => 'ID-Slot harus antara '
                .RegistrationSchema::SLOT_MIN.' dan '.RegistrationSchema::SLOT_MAX.'.',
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
        ];
    }

    /**
     * Pemeriksaan sementara untuk pemilihan KTP/KK versi simulasi
     * (hanya nama dan ukuran dari browser). Dihapus pada Tahap 3
     * saat upload nyata menggantikannya.
     */
    public static function documentError(string $type, string $filename, int $size): ?string
    {
        $definition = RegistrationSchema::document($type);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($filename === '' || mb_strlen($filename) > 255 || ! in_array($extension, $definition['extensions'], true)) {
            return 'Format file harus '.strtoupper(implode(', ', $definition['extensions'])).'.';
        }

        if ($size <= 0 || $size > $definition['max_kb'] * 1024) {
            return 'Ukuran file maksimal '.($definition['max_kb'] / 1024).' MB.';
        }

        return null;
    }
}
