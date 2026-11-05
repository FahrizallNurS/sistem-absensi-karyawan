<?php

namespace App\Enums;

enum JenisPengajuan: string
{
    case Cuti = 'cuti';
    case Izin = 'izin';
    case Lembur = 'lembur';
    case Reimbursement = 'reimbursement';

    public function label(): string
    {
        return match ($this) {
            self::Cuti => 'Cuti',
            self::Izin => 'Izin',
            self::Lembur => 'Lembur',
            self::Reimbursement => 'Reimbursement',
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::Cuti => 'admin.pengajuan.cuti.show',
            self::Izin => 'admin.pengajuan.izin.show',
            self::Lembur => 'admin.pengajuan.lembur.show',
            self::Reimbursement => 'admin.pengajuan.reimbursement.show',
        };
    }

    public static function fromKey(?string $key): ?self
    {
        return self::tryFrom(mb_strtolower(trim((string) $key)));
    }
}
