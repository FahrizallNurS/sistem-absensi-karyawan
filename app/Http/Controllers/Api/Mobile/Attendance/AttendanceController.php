<?php

namespace App\Http\Controllers\Api\Mobile\Attendance;

use App\Actions\Attendance\GetAttendanceHistoryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Attendance\AttendanceHistoryRequest;
use App\Http\Resources\Api\Mobile\Attendance\AttendanceHistoryResource;
use Illuminate\Http\JsonResponse;

class AttendanceController extends Controller
{
    public function history(
        AttendanceHistoryRequest $request,
        GetAttendanceHistoryAction $action
    ): JsonResponse {
        $result = $action->execute(
            $request->user(),
            $request->query('month')
        );

        if (!$result['has_karyawan']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data riwayat presensi berhasil diambil',
            'data' => new AttendanceHistoryResource($result),
        ]);
    }
}