<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'karyawan_id',
    'uuid_pengajuan',
    'tanggal_transaksi',
    'keperluan_pengeluaran',
    'file_lampiran_path',
    'nominal',
    'status',
    'diproses_pada',
    'alasan_penolakan',
    'bukti_transfer_path',
    'catatan_admin',
])]
class PengajuanReimbursement extends Model
{
    protected $table = 'pengajuan_reimbursement';

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'nominal' => 'decimal:2',
            'diproses_pada' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

}
