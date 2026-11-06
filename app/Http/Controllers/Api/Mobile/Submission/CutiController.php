<?php

namespace App\Http\Controllers\Api\Mobile\Submission;

use App\Actions\Submissions\Mobile\StoreCutiSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Submission\StoreCutiRequest;
use App\Http\Resources\Api\Mobile\Submission\SubmissionResource;
use Illuminate\Http\JsonResponse;

final class CutiController extends Controller
{
    public function store(
        StoreCutiRequest $request,
        StoreCutiSubmission $action,
    ): JsonResponse {
        $result = $action->handle(
            $request->user(),
            $request->validated(),
        );

        return response()->json([
            'success' => true,
            'message' => $result->duplikat
                ? 'Pengajuan cuti sudah tercatat sebelumnya.'
                : 'Pengajuan cuti berhasil dikirim.',
            'data' => new SubmissionResource($result->submission),
        ], $result->duplikat ? 200 : 201);
    }
}
