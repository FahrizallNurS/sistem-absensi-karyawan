<?php

namespace App\Mock;

final class AdminProfileData
{
    private const SESSION_KEY = 'mock_admin_profile';

    private const DEFAULT_PROFILE = [
        'name' => 'Gojo Satoru',
        'email' => 'gojosatoru@example.test',
        'position' => 'Administrator',
        'gender' => 'Laki-laki',
        'phone' => '0812-3456-7890',
        'address' => 'Jl. Contoh No. 12, Yogyakarta',
    ];

    private const EDITABLE_FIELDS = ['name', 'gender', 'phone', 'address'];

    public static function get(): array
    {
        $saved = session()->get(self::SESSION_KEY, []);

        return array_replace(
            self::DEFAULT_PROFILE,
            array_intersect_key(
                is_array($saved) ? $saved : [],
                array_flip(self::EDITABLE_FIELDS)
            )
        );
    }

    public static function update(array $values): void
    {
        $editable = array_intersect_key(
            $values,
            array_flip(self::EDITABLE_FIELDS)
        );

        session()->put(self::SESSION_KEY, array_replace(
            array_intersect_key(self::get(), array_flip(self::EDITABLE_FIELDS)),
            $editable
        ));
    }

    public static function identity(): array
    {
        $profile = self::get();
        $words = preg_split('/\s+/u', trim($profile['name'])) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            if ($word !== '') {
                $initials .= mb_substr($word, 0, 1);
            }
        }

        return [
            'name' => $profile['name'],
            'email' => $profile['email'],
            'position' => $profile['position'],
            'initials' => mb_strtoupper($initials ?: 'A'),
        ];
    }
}