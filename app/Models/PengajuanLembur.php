<?php

namespace App\Models;

use \App\Enums\StatusPengajuan;
use App\Support\Attendance\OvertimeWindow;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;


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


    public function overtimeWindow(): OvertimeWindow
    {
        return OvertimeWindow::make(
            $this->tanggal_lembur,
            (string) $this->jam_mulai,
            (string) $this->jam_selesai,
        );
    }

    public function scopeDisetujuiPada(Builder $query, CarbonInterface|string $date): void
    {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        $query->where('status', StatusPengajuan::Disetujui->value)
            ->whereDate('tanggal_lembur', $day);
    }
}
