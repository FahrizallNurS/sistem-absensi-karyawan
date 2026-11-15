<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'jadwal_kerja_id',
    'karyawan_id',
    'tanggal_presensi',
    'waktu_masuk',
    'waktu_keluar',
    'status_kehadiran',
    'menit_terlambat',
    'catatan',
    'keluar_otomatis',
])]
class RekapPresensi extends Model
{
    protected $table = 'rekap_presensi';

    protected function casts(): array
    {
        return [
            'tanggal_presensi' => 'date',
            'waktu_masuk' => 'datetime',
            'waktu_keluar' => 'datetime',
            'menit_terlambat' => 'integer',
            'keluar_otomatis' => 'boolean',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function jadwalKerja(): BelongsTo
    {
        return $this->belongsTo(JadwalKerja::class, 'jadwal_kerja_id');
    }
}