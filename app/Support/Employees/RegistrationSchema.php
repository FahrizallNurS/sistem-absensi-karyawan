<?php

namespace App\Support\Employees;

use InvalidArgumentException;

/**
 * Satu sumber kebenaran untuk definisi wizard pendaftaran karyawan:
 * langkah, field, jenis dokumen, dan batas nilai yang mengikuti database.
 */
final class RegistrationSchema
{
    public const STEP_BIODATA = 1;

    public const STEP_DOCUMENTS = 2;

    public const STEP_ACCOUNT = 3;

    public const STEP_REVIEW = 4;

    public const STEPS = [
        self::STEP_BIODATA => ['title' => 'Biodata', 'subtitle' => 'Data Pribadi'],
        self::STEP_DOCUMENTS => ['title' => 'Dokumen Pendukung', 'subtitle' => 'Dokumen'],
        self::STEP_ACCOUNT => ['title' => 'Pembuatan Akun', 'subtitle' => 'Kredensial & Slot'],
        self::STEP_REVIEW => ['title' => 'Review', 'subtitle' => 'Konfirmasi'],
    ];

    /** Field biodata yang disimpan di draft. */
    public const BIODATA_FIELDS = ['name', 'gender', 'phone', 'position', 'address'];

    /** Field akun yang disimpan di draft. Password tidak pernah termasuk. */
    public const ACCOUNT_FIELDS = ['email', 'fingerprint_slot'];

    /** Kode di database (karyawan.jk_karyawan) => label tampilan. */
    public const GENDERS = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    /** Batas panjang field, mengikuti kolom database. */
    public const MAX_LENGTH = [
        'name' => 100,      // users.nama
        'email' => 100,     // users.email
        'position' => 50,   // karyawan.jabatan
        'address' => 255,   // users.alamat
    ];

    /** Rentang ID-Slot sesuai kapasitas template pada perangkat fingerprint. */
    public const SLOT_MIN = 1;

    public const SLOT_MAX = 127;

    /** Jumlah digit input ID-Slot (001, 002, ... 127). */
    public const SLOT_DIGITS = 3;

    /**
     * Definisi dokumen. Ukuran dalam KB agar langsung dapat dipakai
     * oleh aturan validasi "max" Laravel.
     */
        public const DOCUMENTS = [
        'pasfoto' => [
            'label' => 'Pasfoto Karyawan',
            'extensions' => ['jpg', 'jpeg', 'png'],
            'max_kb' => 2048,
            'required' => false,
        ],
        'ktp' => [
            'label' => 'Kartu Tanda Penduduk (KTP)',
            'extensions' => ['jpg', 'jpeg', 'png', 'pdf'],
            'max_kb' => 5120,
            'required' => true,
        ],
        'kk' => [
            'label' => 'Kartu Keluarga (KK)',
            'extensions' => ['jpg', 'jpeg', 'png', 'pdf'],
            'max_kb' => 5120,
            'required' => false,
        ],
    ];

    public static function totalSteps(): int
    {
        return count(self::STEPS);
    }

    /** @return list<string> */
    public static function documentKeys(): array
    {
        return array_keys(self::DOCUMENTS);
    }

    /** @return array{label: string, extensions: list<string>, max_kb: int, required: bool} */
    public static function document(string $type): array
    {
        return self::DOCUMENTS[$type]
            ?? throw new InvalidArgumentException('Jenis dokumen tidak valid.');
    }

    public static function isDocumentRequired(string $type): bool
    {
        return self::document($type)['required'];
    }

    /** Format ID-Slot untuk tampilan, contoh: 1 menjadi "001". */
    public static function formatSlot(int|string $slot): string
    {
        return str_pad((string) $slot, self::SLOT_DIGITS, '0', STR_PAD_LEFT);
    }
}