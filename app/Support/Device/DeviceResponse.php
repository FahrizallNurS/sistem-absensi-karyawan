<?php

namespace App\Support\Device;

use Illuminate\Http\JsonResponse;
use stdClass;

final class DeviceResponse
{
    /**
     * Bentuk respons sukses untuk mesin: kecil dan selalu sama.
     * `data` kosong dikirim sebagai {} supaya parser JSON di ESP32 tidak bingung.
     */
    public static function success(string $message, array $data = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'code' => 'OK',
            'message' => $message,
            'data' => $data === [] ? new stdClass() : $data,
        ], $status);
    }
}