<?php

namespace App\Support\Employees;

use Illuminate\Database\UniqueConstraintViolationException;

final class RegistrationUniqueViolation
{
    public const EMAIL = 'email';

    public const SLOT = 'slot_fingerprint';

    /** Kolom yang melanggar unique constraint, atau null bila tidak dikenali. */
    public static function field(UniqueConstraintViolationException $exception): ?string
    {
        $message = strtolower($exception->getMessage());

        foreach ([self::SLOT, self::EMAIL] as $field) {
            if (str_contains($message, $field)) {
                return $field;
            }
        }

        return null;
    }
}