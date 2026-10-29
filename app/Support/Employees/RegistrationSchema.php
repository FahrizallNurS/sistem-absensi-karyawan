<?php

namespace App\Support\Employees;

/**
 * Satu sumber kebenaran untuk struktur wizard pendaftaran karyawan:
 * langkah, field draft, jenis dokumen, dan batas upload.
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

    public const BIODATA_FIELDS = ['name', 'gender', 'phone', 'position', 'address'];

    public const ACCOUNT_FIELDS = ['email', 'fingerprint_slot'];

    /** Kunci dokumen => label tampilan. */
    public const DOCUMENTS = [
        'pasfoto' => 'Pasfoto Karyawan',
        'ktp' => 'Foto KTP',
        'kk' => 'Kartu Keluarga (KK)',
    ];

    public const DOCUMENT_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    public const MAX_DOCUMENT_BYTES = 2 * 1024 * 1024;

    public const DRAFT_VERSION = 4;

    public static function totalSteps(): int
    {
        return count(self::STEPS);
    }

    /** @return list<string> */
    public static function documentKeys(): array
    {
        return array_keys(self::DOCUMENTS);
    }
}
