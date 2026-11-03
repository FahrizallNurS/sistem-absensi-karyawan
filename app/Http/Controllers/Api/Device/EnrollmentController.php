<?php

namespace App\Http\Controllers\Api\Device;

use App\Actions\Biometric\CompleteEnrollment;
use App\Actions\Biometric\FindEnrollmentTarget;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Device\CompleteEnrollmentRequest;
use App\Support\Device\DeviceResponse;
use Illuminate\Http\JsonResponse;

final class EnrollmentController extends Controller
{
    /**
     * GET /api/v1/device/enrollments/{slot}
     * 200 = slot boleh didaftarkan, tampilkan nama di mesin.
     */
    public function show(int $slot, FindEnrollmentTarget $findTarget): JsonResponse
    {
        $registration = $findTarget->handle($slot);

        return DeviceResponse::success('Slot siap didaftarkan.', [
            'slot' => $registration->slot_fingerprint,
            'nama' => $registration->karyawan->user->nama,
        ]);
    }

    /**
     * POST /api/v1/device/enrollments/{slot}/complete
     * Mesin mengirim template setelah jari berhasil direkam di sensor.
     */
    public function complete(
        CompleteEnrollmentRequest $request,
        int $slot,
        CompleteEnrollment $completeEnrollment,
    ): JsonResponse {
        $registration = $completeEnrollment->handle(
            slot: $slot,
            template: $request->validated('template'),
            format: $request->validated('format_template'),
            sensorModel: $request->validated('model_sensor'),
            firmware: $request->validated('versi_firmware'),
        );

        return DeviceResponse::success('Sidik jari berhasil didaftarkan.', [
            'slot' => $registration->slot_fingerprint,
            'nama' => $registration->karyawan->user->nama,
        ]);
    }
}