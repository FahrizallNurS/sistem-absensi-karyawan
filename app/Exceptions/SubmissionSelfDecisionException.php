<?php

namespace App\Exceptions;

use RuntimeException;

final class SubmissionSelfDecisionException extends RuntimeException
{
    public static function make(): self
    {
        return new self(
            'Anda tidak dapat memproses pengajuan Anda sendiri. '
            .'Pengajuan ini harus diproses oleh admin lain atau owner.'
        );
    }
}