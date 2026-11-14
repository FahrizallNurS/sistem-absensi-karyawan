<?php

namespace App\Http\Requests\Admin;

use App\Enums\RecapReport;
use App\Support\FilterDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class ExportRecapRequest extends FormRequest
{
    // Akses sudah dijaga middleware auth + EnsureActiveAdmin pada route.
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'string'],
            'month' => ['nullable', 'string'],
            'q' => ['nullable', 'string'],
        ];
    }

    public function search(): string
    {
        return trim((string) $this->validated('q', ''));
    }

    public function period(RecapReport $report): CarbonImmutable
    {
        return FilterDate::resolve(
            (string) $this->validated($report->periodParam(), ''),
            $report->periodFormat(),
        );
    }
}