<?php

namespace App\Enums;

use App\Actions\Recap\GetDailyRecapAction;
use App\Actions\Recap\GetMonthlyRecapAction;
use App\Actions\Recap\GetOvertimeRecapAction;
use App\Actions\Recap\RecapAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Satu-satunya sumber definisi tab modul Rekap.
 * Dipakai oleh tampilan web (tab, tabel) maupun export PDF.
 */
enum RecapReport: string
{
    case Daily = 'daily';
    case Monthly = 'monthly';
    case Overtime = 'overtime';

    public function tabLabel(): string
    {
        return match ($this) {
            self::Daily => 'Rekap Harian',
            self::Monthly => 'Rekap Bulanan',
            self::Overtime => 'Rekap Lembur',
        };
    }

    public function title(): string
    {
        return $this->tabLabel().' Karyawan';
    }

    // Nama route tab, mis. admin.rekap.daily.
    public function routeName(): string
    {
        return 'admin.rekap.'.$this->value;
    }

    /**
     * Kolom data setelah kolom Nama. `caption` (opsional) adalah kunci nilai
     * yang tampil sebagai keterangan kecil di bawah nilai kolom.
     *
     * @return list<array{key: string, label: string, caption?: string}>
     */
    public function columns(): array
    {
        return match ($this) {
            self::Daily => [
                ['key' => 'check_in', 'label' => 'Jam Masuk', 'caption' => 'check_in_source'],
                ['key' => 'check_out', 'label' => 'Jam Keluar', 'caption' => 'check_out_source'],
                ['key' => 'late_minutes', 'label' => 'Keterlambatan (menit)'],
                ['key' => 'overtime_hours', 'label' => 'Total Jam Lembur (jam)'],
            ],
            self::Monthly => [
                ['key' => 'present', 'label' => 'Masuk'],
                ['key' => 'izin', 'label' => 'Izin'],
                ['key' => 'cuti', 'label' => 'Cuti'],
                ['key' => 'absent', 'label' => 'Tanpa Absensi'],
            ],
            self::Overtime => [
                ['key' => 'overtime_hours', 'label' => 'Total Lembur (jam)'],
            ],
        };
    }

    // Nama query string filter periode; sama dengan properti Livewire-nya.
    public function periodParam(): string
    {
        return match ($this) {
            self::Daily => 'date',
            self::Monthly, self::Overtime => 'month',
        };
    }

    public function periodFormat(): string
    {
        return match ($this) {
            self::Daily => 'Y-m-d',
            self::Monthly, self::Overtime => 'Y-m',
        };
    }

    public function periodLabel(): string
    {
        return match ($this) {
            self::Daily => 'Tanggal',
            self::Monthly, self::Overtime => 'Bulan',
        };
    }

    public function formatPeriod(CarbonImmutable $period): string
    {
        $period = $period->locale('id');

        return match ($this) {
            self::Daily => $period->translatedFormat('j F Y'),
            self::Monthly, self::Overtime => $period->translatedFormat('F Y'),
        };
    }

    // Mis. rekap-harian-2026-11-14.pdf
    public function filename(CarbonImmutable $period): string
    {
        return Str::slug($this->tabLabel())
            .'-'.$period->format($this->periodFormat()).'.pdf';
    }

    /** @return class-string<RecapAction> */
    public function action(): string
    {
        return match ($this) {
            self::Daily => GetDailyRecapAction::class,
            self::Monthly => GetMonthlyRecapAction::class,
            self::Overtime => GetOvertimeRecapAction::class,
        };
    }
}