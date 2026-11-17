<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Recap\ExportRecapPdf;
use App\Enums\RecapReport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\FilterDate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class RecapExportController extends Controller
{
    public function __invoke(
        Request $request,
        string $report,
        ExportRecapPdf $export,
    ): Response {
        $recap = RecapReport::tryFrom($report);
        abort_if($recap === null, 404);

        $owner = $request->user();
        abort_unless($owner instanceof User && $owner->canAccessOwnerPanel(), 403);

        $filters = $request->validate([
            'date' => ['nullable', 'string', 'max:10'],
            'month' => ['nullable', 'string', 'max:7'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        return $export->execute(
            report: $recap,
            period: FilterDate::resolve(
                (string) ($filters[$recap->periodParam()] ?? ''),
                $recap->periodFormat(),
            ),
            search: trim((string) ($filters['q'] ?? '')),
            printedBy: $owner,
        );
    }
}
