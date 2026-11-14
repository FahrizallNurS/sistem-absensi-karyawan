<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Recap\ExportRecapPdf;
use App\Enums\RecapReport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportRecapRequest;
use Illuminate\Http\Response;

class RecapExportController extends Controller
{
    public function __invoke(
        ExportRecapRequest $request,
        RecapReport $report,
        ExportRecapPdf $export,
    ): Response {
        return $export->execute(
            report: $report,
            period: $request->period($report),
            search: $request->search(),
            printedBy: $request->user(),
        );
    }
}