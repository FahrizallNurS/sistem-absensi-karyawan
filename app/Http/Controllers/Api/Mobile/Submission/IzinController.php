<?php

namespace App\Http\Controllers\Api\Mobile\Submission;

use App\Actions\Submissions\Mobile\StoreIzinSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Submission\StoreIzinRequest;
use App\Http\Resources\Api\Mobile\Submission\SubmissionResource;
use Illuminate\Http\JsonResponse;

final class IzinController extends Controller
{
    public function store(
        StoreIzinRequest $request,
        StoreIzinSubmission $action,
    ): JsonResponse {
        $result = $action->handle(
            $request->user(),
            $request->validated(),
            $request->file('lampiran'),
        );

        return response()->json([
            'success' => true,
            'message' => $result->duplikat
                ? 'Pengajuan izin sudah tercatat sebelumnya.'
                : 'Pengajuan izin berhasil dikirim.',
            'data' => new SubmissionResource($result->submission),
        ], $result->duplikat ? 200 : 201);
    }
}
