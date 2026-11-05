<?php

namespace App\Http\Controllers\Api\Mobile\Profile;

use App\Actions\Account\ChangeMobilePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Profile\UpdatePasswordRequest;
use Illuminate\Http\JsonResponse;

final class PasswordController extends Controller
{
    /**
     * PUT /api/v1/mobile/me/password
     */
    public function update(UpdatePasswordRequest $request, ChangeMobilePassword $action): JsonResponse
    {
        $user = $request->user();

        $action->handle(
            $user,
            $request->validated('password'),
            $user->currentAccessToken()->getKey(),
        );

        return response()->json(['message' => 'Password berhasil diubah.']);
    }
}