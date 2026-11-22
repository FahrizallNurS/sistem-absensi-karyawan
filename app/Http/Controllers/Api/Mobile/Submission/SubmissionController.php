<?php

namespace App\Http\Controllers\Api\Mobile\Submission;

use App\Actions\Submissions\FindSubmissionAction;
use App\Actions\Submissions\ListSubmissionsAction;
use App\Enums\JenisPengajuan;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Mobile\Submission\SubmissionDetailResource;
use App\Http\Resources\Api\Mobile\Submission\SubmissionListItemResource;
use App\Support\Submissions\SubmissionAttachmentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SubmissionController extends Controller
{
    public function options(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'jenis_izin' => config('submission.jenis_izin'),
                'batas' => [
                    'attachment_max_kb' => (int) config('submission.attachment_max_kb'),
                    'attachment_mimes' => config('submission.attachment_mimes'),
                    'izin_back_days' => (int) config('submission.izin_back_days'),
                    'lembur_back_days' => (int) config('submission.lembur_back_days'),
                    'lembur_max_minutes' => (int) config('submission.lembur_max_minutes'),
                    'reimbursement_max_amount' => (int) config('submission.reimbursement_max_amount'),
                    'text_max_length' => (int) config('submission.text_max_length'),
                    'jenis_cuti_max_length' => (int) config('submission.jenis_cuti_max_length'),
                ],
            ],
        ]);
    }

    public function index(
        Request $request,
        ListSubmissionsAction $action,
    ): JsonResponse {
        $submissions = $action->execute(
            status: trim((string) $request->query('status', '')),
            type: trim((string) $request->query('jenis', '')),
            sort: 'terbaru',
            perPage: $request->integer(
                'per_page',
                (int) config('submission.per_page_default'),
            ),
            karyawanId: $this->employeeId($request),
        );

        return response()->json([
            'success' => true,
            'data' => SubmissionListItemResource::collection($submissions)
                ->toArray($request),
            'meta' => [
                'current_page' => $submissions->currentPage(),
                'per_page' => $submissions->perPage(),
                'last_page' => $submissions->lastPage(),
                'total' => $submissions->total(),
                'from' => $submissions->firstItem(),
                'to' => $submissions->lastItem(),
            ],
        ]);
    }

    public function show(
        Request $request,
        string $jenis,
        int $id,
        FindSubmissionAction $action,
    ): JsonResponse {
        $submission = $action->execute(
            $this->type($jenis),
            $id,
            $this->employeeId($request),
        );

        if ($submission === null) {
            throw MobileSubmissionException::notFound();
        }

        return response()->json([
            'success' => true,
            'data' => new SubmissionDetailResource($submission),
        ]);
    }

    public function lampiran(
        Request $request,
        string $jenis,
        int $id,
        FindSubmissionAction $action,
        SubmissionAttachmentStorage $storage,
    ): StreamedResponse {
        $type = $this->type($jenis);

        $submission = $action->execute(
            $type,
            $id,
            $this->employeeId($request),
        );

        if ($submission === null) {
            throw MobileSubmissionException::notFound();
        }

        // DIUBAH: pakai 'disk_path' (path relatif di disk),
        // bukan 'path' yang berisi URL.
        $path = match ($type) {
            JenisPengajuan::Izin => data_get(
                $submission,
                'detail.attachment.disk_path',
            ),
            JenisPengajuan::Reimbursement => data_get(
                $submission,
                'detail.receipt.disk_path',
            ),
            default => null,
        };

        return $this->stream($storage, $path);
    }

    public function buktiTransfer(
        Request $request,
        int $id,
        FindSubmissionAction $action,
        SubmissionAttachmentStorage $storage,
    ): StreamedResponse {
        $submission = $action->execute(
            JenisPengajuan::Reimbursement,
            $id,
            $this->employeeId($request),
        );

        if ($submission === null) {
            throw MobileSubmissionException::notFound();
        }

        // DIUBAH: 'path' -> 'disk_path'
        return $this->stream(
            $storage,
            data_get($submission, 'detail.transfer_proof.disk_path'),
        );
    }

    private function employeeId(Request $request): int
    {
        $employee = $request->user()?->karyawan;

        if ($employee === null) {
            throw MobileSubmissionException::employeeNotFound();
        }

        return (int) $employee->getKey();
    }

    private function type(string $jenis): JenisPengajuan
    {
        return JenisPengajuan::fromKey($jenis)
            ?? throw MobileSubmissionException::notFound();
    }

    private function stream(
        SubmissionAttachmentStorage $storage,
        mixed $path,
    ): StreamedResponse {
        if (! is_string($path) || trim($path) === '') {
            throw MobileSubmissionException::notFound();
        }

        return $storage->response($path);
    }
}
