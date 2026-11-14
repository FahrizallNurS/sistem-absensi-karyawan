<?php

namespace App\Enums;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Illuminate\Database\Eloquent\Model;

enum JenisPengajuan: string
{
    case Cuti = 'cuti';
    case Izin = 'izin';
    case Lembur = 'lembur';
    case Reimbursement = 'reimbursement';

    public function modelClass(): string
    {
        return match ($this) {
            self::Cuti => PengajuanCuti::class,
            self::Izin => PengajuanIzin::class,
            self::Lembur => PengajuanLembur::class,
            self::Reimbursement => PengajuanReimbursement::class,
        };
    }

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
