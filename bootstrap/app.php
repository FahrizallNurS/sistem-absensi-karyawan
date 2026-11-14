<?php

use App\Exceptions\Device\DeviceException;
use App\Exceptions\Mobile\MobileAttendanceException;
use App\Exceptions\Mobile\MobileSubmissionException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',

                then: function () {
            require base_path('routes/owner.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'owner.auth' => \App\Http\Middleware\EnsureOwnerAuthenticated::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport(DeviceException::class);
        $exceptions->dontReport(MobileAttendanceException::class);
        $exceptions->dontReport(MobileSubmissionException::class);
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/v1/device/*')) {
                return response()->json([
                    'success' => false,
                    'code' => 'VALIDATION_ERROR',
                    'message' => $e->validator->errors()->first(),
                ], 422);
            }
        });
    })->create();
