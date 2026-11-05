<?php

namespace App\Http\Middleware;

use App\Exceptions\Device\DeviceException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyDeviceKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.device.key');
        $provided = (string) $request->header('X-Device-Key');

        // Kunci belum diatur di .env => tolak semua (gagal tertutup).
        if ($expected === '' || ! hash_equals($expected, $provided)) {
            throw DeviceException::unauthorized();
        }

        return $next($request);
    }
}