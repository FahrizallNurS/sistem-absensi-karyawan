<?php

namespace App\Http\Controllers\Api\Mobile\Submission;

use App\Actions\Submissions\Mobile\StoreLemburSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Submission\StoreLemburRequest;
use App\Http\Resources\Api\Mobile\Submission\SubmissionResource;
use Illuminate\Http\JsonResponse;

final class LemburController extends Controller
{
    public function store(
        StoreLemburRequest $request,
        StoreLemburSubmission $action,
    ): JsonResponse {
        $result = $action->handle(
            $request->user(),
            $request->validated(),
        );

        return response()->json([
            'success' => true,
            'message' => $result->duplikat
                ? 'Pengajuan lembur sudah tercatat sebelumnya.'
                : 'Pengajuan lembur berhasil dikirim.',
            'data' => new SubmissionResource($result->submission),
        ], $result->duplikat ? 200 : 201);
    }
}
