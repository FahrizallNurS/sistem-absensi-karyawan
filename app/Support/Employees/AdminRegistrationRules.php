<?php

namespace App\Support\Employees;

use Illuminate\Validation\Rule;

/**
 * Menyesuaikan aturan registrasi karyawan dengan field form pembuatan Admin,
 * sehingga Admin dan karyawan tunduk pada aturan yang sama.
 */
final class AdminRegistrationRules
{
    /** Field form Admin => field pada EmployeeRegistrationRules. */
    private const FIELD_MAP = [
        'name' => 'form.name',
        'gender' => 'form.gender',
        'phone' => 'form.phone',
        'address' => 'form.address',
        'email' => 'accountEmail',
        'fingerprintSlot' => 'fingerprintSlot',
        'password' => 'password',
        'passwordConfirmation' => 'passwordConfirmation',
        'photo' => 'profilePhoto',
        'ktp' => 'ktpPhoto',
        'kk' => 'kkPhoto',
    ];

    private const STEP_FIELDS = [
        RegistrationSchema::STEP_BIODATA => ['name', 'gender', 'phone', 'address'],
        RegistrationSchema::STEP_DOCUMENTS => ['photo', 'ktp', 'kk'],
        RegistrationSchema::STEP_ACCOUNT => ['email', 'fingerprintSlot', 'password', 'passwordConfirmation'],
    ];

    private const ATTRIBUTE_OVERRIDES = [
        'email' => 'Email Admin',
        'photo' => 'Pasfoto Admin',
    ];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::only(array_keys(self::FIELD_MAP));
    }

    /** @return array<string, mixed> kosong bila langkah tidak punya aturan (mis. review). */
    public static function forStep(int $step): array
    {
        return self::only(self::STEP_FIELDS[$step] ?? []);
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function only(array $fields): array
    {
        $source = self::sourceRules();
        $rules = [];

        foreach ($fields as $field) {
            $rules[$field] = $source[self::FIELD_MAP[$field]];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return self::remapKeys(EmployeeRegistrationRules::messages());
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            ...self::remapKeys(EmployeeRegistrationRules::attributes()),
            ...self::ATTRIBUTE_OVERRIDES,
        ];
    }

    /** @return array<string, mixed> */
    private static function sourceRules(): array
    {
        return [
            ...EmployeeRegistrationRules::biodata(),
            ...EmployeeRegistrationRules::account(),
            // Form Admin memakai label ("Laki-laki"), bukan kode database.
            'form.gender' => ['required', Rule::in(array_values(RegistrationSchema::GENDERS))],
            'profilePhoto' => EmployeeRegistrationRules::document('pasfoto', true),
            'ktpPhoto' => EmployeeRegistrationRules::document('ktp', true),
            'kkPhoto' => EmployeeRegistrationRules::document('kk', true),
        ];
    }

    /**
     * @param  array<string, string>  $items
     * @return array<string, string>
     */
    private static function remapKeys(array $items): array
    {
        $targets = array_flip(self::FIELD_MAP);
        $mapped = [];

        foreach ($items as $key => $value) {
            $mapped[self::remapKey((string) $key, $targets)] = $value;
        }

        return $mapped;
    }

    /** @param array<string, string> $targets sumber => target */
    private static function remapKey(string $key, array $targets): string
    {
        foreach ($targets as $source => $target) {
            if ($key === $source || str_starts_with($key, $source.'.')) {
                return $target.substr($key, strlen($source));
            }
        }

        return $key;
    }
}