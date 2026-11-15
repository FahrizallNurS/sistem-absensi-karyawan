<?php

namespace App\Http\Controllers\Api\Mobile\Notification;

use App\Actions\Notifications\RegisterDeviceToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Notification\DeviceTokenRequest;
use Illuminate\Http\JsonResponse;

final class DeviceTokenController extends Controller
{
    public function store(DeviceTokenRequest $request, RegisterDeviceToken $action): JsonResponse
    {
        $action->handle(
            $request->user(),
            $request->validated('token'),
            $request->validated('platform'),
            $request->validated('device_name'),
        );

        return response()->json(['success' => true, 'message' => 'Token perangkat tersimpan.']);
    }

    public function destroy(DeviceTokenRequest $request): JsonResponse
    {
        $request->user()
            ->tokenPerangkat()
            ->where('token', $request->validated('token'))
            ->delete();

        return response()->json(['success' => true, 'message' => 'Token perangkat dihapus.']);
    }
}   