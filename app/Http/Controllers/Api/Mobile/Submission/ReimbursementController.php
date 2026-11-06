<?php

namespace App\Http\Controllers\Api\Mobile\Submission;

use App\Actions\Submissions\Mobile\StoreReimbursementSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Submission\StoreReimbursementRequest;
use App\Http\Resources\Api\Mobile\Submission\SubmissionResource;
use Illuminate\Http\JsonResponse;

final class ReimbursementController extends Controller
{
    public function store(
        StoreReimbursementRequest $request,
        StoreReimbursementSubmission $action,
    ): JsonResponse {
        $result = $action->handle(
            $request->user(),
            $request->validated(),
            $request->file('lampiran'),
        );

        return response()->json([
            'success' => true,
            'message' => $result->duplikat
                ? 'Pengajuan reimbursement sudah tercatat sebelumnya.'
                : 'Pengajuan reimbursement berhasil dikirim.',
            'data' => new SubmissionResource($result->submission),
        ], $result->duplikat ? 200 : 201);
    }
}
