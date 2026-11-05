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
            // WIB tanpa offset, atau ISO 8601 dengan offset/Z.
            'scanned_at' => [
                'required',
                'date_format:Y-m-d H:i:s,Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z',
            ],
        ];
    }

    public function scannedAt(): CarbonImmutable
    {
        $timezone = config('app.timezone');

        return CarbonImmutable::parse($this->validated('scanned_at'), $timezone)
            ->setTimezone($timezone);
    }
}
