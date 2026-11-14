<?php

namespace App\Http\Controllers\Api\Device;

use App\Actions\Attendance\RecordFingerprintAttendance;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Device\StoreAttendanceRequest;
use App\Support\Device\DeviceResponse;
use Carbon\CarbonImmutable;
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
        // Waktu presensi ditentukan server saat request diterima, bukan oleh mesin.
        $receivedAt = CarbonImmutable::now(config('attendance.mobile.timezone'));

        $result = $recordAttendance->handle(
            uuid: $request->validated('uuid'),
            slot: (int) $request->validated('slot'),
            receivedAt: $receivedAt,
        );

        return DeviceResponse::success($result->message(), $result->toArray());
    }
}