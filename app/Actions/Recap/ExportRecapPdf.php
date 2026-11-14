<?php

namespace App\Actions\Recap;

use App\Enums\RecapReport;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Response;

final class ExportRecapPdf
{
    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * Buat dan unduh PDF rekap sesuai filter yang dipilih.
     */
    public function execute(
        RecapReport $report,
        CarbonImmutable $period,
        string $search,
        User $printedBy,
    ): Response {
        $rows = $this->container
            ->make($report->action())
            ->all($period, $search);

        return Pdf::loadView('pdf.recap', [
            'report' => $report,
            'periodText' => $report->formatPeriod($period),
            'search' => $search,
            'columns' => $report->columns(),
            'rows' => $rows,
            'printedAt' => CarbonImmutable::now(config('attendance.mobile.timezone'))->locale('id'),
            'printedBy' => $printedBy->nama,
        ])
            ->setPaper('a4', 'portrait')
            ->download($report->filename($period));
    }
}