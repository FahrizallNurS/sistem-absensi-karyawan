<?php

namespace App\Livewire\Forms;

use App\Models\JadwalKerja;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

class WorkScheduleForm extends Form
{
    public const MAX_GRACE_MINUTES = 120;

    public string $name = '';

    public string $start = '08:00';

    public string $end = '17:00';

    public string|int $grace_minutes = 0;

    public array $hari_kerja = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];

    public function setSchedule(JadwalKerja $schedule): void
    {
        $this->name = $schedule->nama_jadwal;
        $this->start = substr($schedule->jam_masuk, 0, 5);
        $this->end = substr($schedule->jam_pulang, 0, 5);
        $this->grace_minutes = $schedule->toleransi_terlambat;
        $this->hari_kerja = $schedule->hari_kerja ?? ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:30',
            ],
            'start' => [
                'required',
                'date_format:H:i',
            ],
            'end' => [
                'required',
                'date_format:H:i',
            ],
            'grace_minutes' => [
                'required',
                'integer',
                'between:0,'.self::MAX_GRACE_MINUTES,
            ],
            'hari_kerja' => [
                'required',
                'array',
                'min:1',
                'max:7',
                'distinct',
            ],
            'hari_kerja.*' => [
                'required',
                'string',
                Rule::in(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']),
            ],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'name' => 'nama jam kerja',
            'start' => 'jam masuk',
            'end' => 'jam pulang',
            'grace_minutes' => 'toleransi keterlambatan',
            'hari_kerja' => 'hari kerja',
        ];
    }

    public function normalized(): array
    {
        return [
            'nama_jadwal' => trim($this->name),
            'jam_masuk' => $this->start,
            'jam_pulang' => $this->end,
            'toleransi_terlambat' => (int) $this->grace_minutes,
            'hari_kerja' => $this->hari_kerja,
        ];
    }

    public function arrivalDeadlineLabel(): ?string
    {
        $start = $this->start;
        $minutes = filter_var($this->grace_minutes, FILTER_VALIDATE_INT);

        if (
            ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start)
            || $minutes === false
            || $minutes < 0
            || $minutes > self::MAX_GRACE_MINUTES
        ) {
            return null;
        }

        $startAt = CarbonImmutable::today('Asia/Jakarta')->setTimeFromTimeString($start);
        $deadline = $startAt->addMinutes($minutes);

        return $deadline->format('H:i').($deadline->isSameDay($startAt) ? '' : ' (+1 hari)');
    }
}
