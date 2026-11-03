<?php

namespace App\Http\Controllers\Api\Device;

use App\Actions\Attendance\RecordFingerprintAttendance;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Device\StoreAttendanceRequest;
use App\Support\Device\DeviceResponse;
use Illuminate\Http\JsonResponse;

final class AttendanceController extends Controller
{
    /**
     * POST /api/v1/device/attendances
     */
    public function store(
        StoreAttendanceRequest $request,
        RecordFingerprintAttendance $recordAttendance,
    ): JsonResponse {
        $result = $recordAttendance->handle(
            uuid: $request->validated('uuid'),
            slot: (int) $request->validated('slot'),
            scannedAt: $request->scannedAt(),
        );

        return DeviceResponse::success($result->message(), $result->toArray());
    }
}