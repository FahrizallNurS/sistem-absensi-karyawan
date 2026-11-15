<?php

namespace App\Support\Profile;

final class Initials
{
    /** Huruf awal dari maksimal $max kata pertama, kapital. */
    public static function from(string $name, int $max = 2): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $letters = array_map(
            static fn (string $word): string => mb_substr($word, 0, 1),
            array_slice($words, 0, $max),
        );

        return mb_strtoupper(implode('', $letters)) ?: '?';
    }
}