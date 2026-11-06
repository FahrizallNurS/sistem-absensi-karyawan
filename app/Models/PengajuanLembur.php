<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'karyawan_id',
    'uuid_pengajuan',
    'tanggal_lembur',
    'jam_mulai',
    'jam_selesai',
    'alasan_lembur',
    'status',
    'diproses_pada',
    'alasan_penolakan',
])]
class PengajuanLembur extends Model
{
    protected $table = 'pengajuan_lembur';

    protected function casts(): array
    {
        return [
            'tanggal_lembur' => 'date',
            'diproses_pada' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
