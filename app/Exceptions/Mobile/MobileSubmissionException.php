<?php

namespace App\Exceptions\Mobile;

use Illuminate\Http\JsonResponse;
use RuntimeException;

final class MobileSubmissionException extends RuntimeException
{
    private function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public static function employeeNotFound(): self
    {
        return new self(
            'EMPLOYEE_NOT_FOUND',
            'Akun Anda tidak terdaftar sebagai data karyawan.',
            422,
        );
    }

    public static function overlap(array $context = []): self
    {
        return new self(
            'SUBMISSION_OVERLAP',
            'Pengajuan bentrok dengan pengajuan lain yang masih diproses.',
            409,
            $context,
        );
    }

    public static function notFound(): self
    {
        return new self(
            'SUBMISSION_NOT_FOUND',
            'Pengajuan tidak ditemukan.',
            404,
        );
    }

    public static function uuidConflict(): self
    {
        return new self(
            'UUID_CONFLICT',
            'Kode pengajuan sudah dipakai untuk karyawan lain.',
            409,
        );
    }

    public static function attachmentStoreFailed(): self
    {
        return new self(
            'ATTACHMENT_STORE_FAILED',
            'Lampiran gagal disimpan. Coba lagi.',
            500,
        );
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
            'data' => $this->context === [] ? null : $this->context,
        ], $this->status);
    }
}
