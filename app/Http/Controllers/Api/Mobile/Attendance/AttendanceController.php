<?php

namespace App\Http\Controllers\Api\Mobile\Attendance;

use App\Actions\Attendance\CheckAttendanceLocation;
use App\Actions\Attendance\GetAttendanceDay;
use App\Actions\Attendance\GetAttendanceHistoryAction;
use App\Actions\Attendance\RecordMobileAttendance;
use App\Exceptions\Mobile\MobileAttendanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Attendance\AttendanceHistoryRequest;
use App\Http\Requests\Api\Mobile\Attendance\CheckAttendanceLocationRequest;
use App\Http\Requests\Api\Mobile\Attendance\StoreMobileAttendanceRequest;
use App\Http\Resources\Api\Mobile\Attendance\AttendanceHistoryResource;
use App\Http\Resources\Api\Mobile\Attendance\TodayAttendanceResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function today(
        Request $request,
        GetAttendanceDay $action,
    ): JsonResponse {
        $employee = $request->user()->karyawan
            ?? throw MobileAttendanceException::employeeNotFound();

        $day = $action->handle(
            $employee,
            CarbonImmutable::now(config('attendance.mobile.timezone')),
        );

        return response()->json([
            'success' => true,
            'message' => 'Data presensi hari ini berhasil diambil.',
            'data' => new TodayAttendanceResource($day),
        ]);
    }

    public function locationCheck(
        CheckAttendanceLocationRequest $request,
        CheckAttendanceLocation $action,
    ): JsonResponse {
        $result = $action->handle(
            $request->user(),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
            (float) $request->validated('accuracy_m'),
        );

        return response()->json([
            'success' => true,
            'message' => $result->pesan,
            'data' => $result->toArray(),
        ]);
    }

    public function store(
        StoreMobileAttendanceRequest $request,
        RecordMobileAttendance $action,
    ): JsonResponse {
        $result = $action->handle(
            $request->user(),
            $request->validated('uuid_presensi'),
            $request->jenisPresensi(),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
            (float) $request->validated('accuracy_m'),
        );

        return response()->json([
            'success' => true,
            'message' => $result->message(),
            'data' => $result->toArray(),
        ], $result->duplikat ? 200 : 201);
    }

    public function history(
        AttendanceHistoryRequest $request,
        GetAttendanceHistoryAction $action
    ): JsonResponse {
        $result = $action->execute(
            $request->user(),
            $request->query('month')
        );

        if (! $result['has_karyawan']) {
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
