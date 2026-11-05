<?php

namespace App\Http\Requests\Api\Device;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'slot' => ['required', 'integer', 'between:1,65535'],
            // Jam lokal dari mesin (NTP), contoh: 2026-11-03 07:58:12
            'scanned_at' => ['required', 'date_format:Y-m-d H:i:s'],
        ];
    }

    public function scannedAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $this->validated('scanned_at'),
            config('app.timezone')
        );
    }
}