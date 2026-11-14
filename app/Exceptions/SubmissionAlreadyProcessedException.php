<?php

namespace App\Exceptions;

use RuntimeException;

final class SubmissionAlreadyProcessedException extends RuntimeException
{
    public static function make(): self
    {
        return new self('Pengajuan ini sudah diproses sebelumnya.');
    }
}