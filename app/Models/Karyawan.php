<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'users_id',
    'jk_karyawan',
    'jabatan',
    'pas_foto_path',
    'ktp_path',
    'kk_path',
])]
class Karyawan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'karyawan';

    protected function employeeCode(): Attribute
    {
        return Attribute::get(
            fn (): string => 'EMP-'.str_pad(
                (string) $this->getKey(),
                3,
                '0',
                STR_PAD_LEFT,
            ),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public function registrasiBiometrik(): HasOne
    {
        return $this->hasOne(RegistrasiBiometrik::class, 'karyawan_id');
    }

    public function jadwalKaryawan(): HasMany
    {
        return $this->hasMany(JadwalKaryawan::class, 'karyawan_id');
    }

    /**
     * Penugasan jadwal yang berlaku hari ini
     * (berlaku_mulai <= hari ini, berlaku_sampai kosong atau >= hari ini).
     * Kalau ada beberapa, diambil yang berlaku_mulai-nya paling baru.
     */
    public function jadwalAktif(): HasOne
    {
        return $this->hasOne(JadwalKaryawan::class, 'karyawan_id')->ofMany(
            ['berlaku_mulai' => 'max', 'id' => 'max'],
            function (Builder $query): void {
                $query->whereDate('berlaku_mulai', '<=', today())
                    ->where(function (Builder $q): void {
                        $q->whereNull('berlaku_sampai')
                            ->orWhereDate('berlaku_sampai', '>=', today());
                    });
            }
        );
    }

    public function scopeActiveMatching(Builder $query, string $search = ''): void
    {
        $query->whereHas('user', function (Builder $user) use ($search): void {
            $user
                ->where('is_active', true)
                ->when(
                    $search !== '',
                    fn (Builder $user) => $user->where('nama', 'like', "%{$search}%"),
                );
        });
    }

    /**
     * Karyawan yang sudah terdaftar pada atau sebelum $date (hari pendaftaran ikut).
     * created_at kosong dianggap terdaftar sejak awal, supaya data lama tidak hilang.
     */
    public function scopeRegisteredOnOrBefore(Builder $query, CarbonInterface $date): void
    {
        $query->where(function (Builder $query) use ($date): void {
            $query->whereNull('karyawan.created_at')
                ->orWhereDate('karyawan.created_at', '<=', $date->toDateString());
        });
    }

    public function scopeForRecap(Builder $query, string $search = ''): void
    {
        $query
            ->with('user:id,nama,profil_foto_path')
            ->activeMatching($search)
            ->orderedByName();
    }

    public function scopeOrderedByName(Builder $query): void
    {
        $query
            ->orderBy(
                User::query()
                    ->select('nama')
                    ->whereColumn('users.id', 'karyawan.users_id'),
            )
            ->orderBy('karyawan.id');
    }

    public function rekapPresensi(): HasMany
    {
        return $this->hasMany(RekapPresensi::class, 'karyawan_id');
    }

    public function logPresensi(): HasMany
    {
        return $this->hasMany(LogPresensi::class, 'karyawan_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'karyawan_id');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'karyawan_id');
    }

    public function pengajuanLembur(): HasMany
    {
        return $this->hasMany(PengajuanLembur::class, 'karyawan_id');
    }

    public function pengajuanReimbursement(): HasMany
    {
        return $this->hasMany(PengajuanReimbursement::class, 'karyawan_id');
    }
}
