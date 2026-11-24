<?php

namespace App\Support\Attendance;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Jendela waktu satu pengajuan lembur: tanggal, jam mulai, dan durasinya.
 *
 * Aturan durasi (termasuk lembur yang melewati tengah malam) tidak dihitung
 * ulang di sini, melainkan didelegasikan ke OvertimeDuration::minutes().
 * Jam selesai diturunkan dari jam mulai + durasi, sehingga hanya ada satu
 * aturan "melewati tengah malam" di seluruh aplikasi.
 *
 * Durasi di sini adalah durasi mentah sesuai pengajuan, bukan durasi yang
 * dibulatkan untuk rekap (lihat OvertimeDuration::rounded()).
 */
final readonly class OvertimeWindow
{
    private const TIMEZONE_LABEL = 'WIB';

    private function __construct(
        private CarbonImmutable $start,
        private int $minutes,
    ) {}

    /**
     * @param  string  $startTime  H:i atau H:i:s
     * @param  string  $endTime  H:i atau H:i:s
     */
    public static function make(
        CarbonInterface|string $date,
        string $startTime,
        string $endTime,
    ): self {
        $startTime = self::hourMinute($startTime);
        $endTime = self::hourMinute($endTime);

        return new self(
            // Hitungan kalender murni: UTC dipakai agar hasilnya tidak
            // bergantung pada zona waktu aplikasi.
            CarbonImmutable::parse(
                CarbonImmutable::parse($date)->toDateString().' '.$startTime,
                'UTC',
            ),
            OvertimeDuration::minutes($startTime, $endTime),
        );
    }

    public function startTime(): string
    {
        return $this->start->format('H:i');
    }

    public function endTime(): string
    {
        return $this->end()->format('H:i');
    }

    public function endDate(): string
    {
        return $this->end()->toDateString();
    }

    public function endsNextDay(): bool
    {
        return $this->endDate() !== $this->start->toDateString();
    }

    public function durationMinutes(): int
    {
        return $this->minutes;
    }

    public function durationLabel(): string
    {
        $hours = intdiv($this->minutes, 60);
        $remainder = $this->minutes % 60;

        $label = implode(' ', array_filter([
            $hours > 0 ? "{$hours} jam" : null,
            $remainder > 0 ? "{$remainder} menit" : null,
        ]));

        return $label !== '' ? $label : '0 menit';
    }

    public function toArray(): array
    {
        return [
            'start_time' => $this->startTime(),
            'end_time' => $this->endTime(),
            'end_date' => $this->endDate(),
            'ends_next_day' => $this->endsNextDay(),
            'start_time_label' => $this->start->format('H.i').' '.self::TIMEZONE_LABEL,
            'end_time_label' => $this->end()->format('H.i').' '.self::TIMEZONE_LABEL
                .($this->endsNextDay() ? ' (keesokan hari)' : ''),
            'duration_minutes' => $this->durationMinutes(),
            'duration_label' => $this->durationLabel(),
        ];
    }

    private function end(): CarbonImmutable
    {
        return $this->start->addMinutes($this->minutes);
    }

    private static function hourMinute(string $time): string
    {
        return substr($time, 0, 5);
    }
}