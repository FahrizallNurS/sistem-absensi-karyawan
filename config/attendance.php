<?php

return [
    // Selisih jam mesin yang masih ditoleransi ke masa depan (menit).
    'scan_max_future_minutes' => 5,

    // Antrean offline mesin tertua yang masih diterima (hari).
    'scan_max_age_days' => 7,

    'mobile' => [
        'timezone' => env('MOBILE_ATTENDANCE_TIMEZONE', 'Asia/Jakarta'),
        'max_accuracy_m' => (int) env('MOBILE_ATTENDANCE_MAX_ACCURACY_M', 100),
    ],

    'map' => [
        'default_latitude' => -7.7956,
        'default_longitude' => 110.3695,
        'zoom' => 15,
    ],

    'geocoding' => [
        'endpoint' => env(
            'NOMINATIM_REVERSE_URL',
            'https://nominatim.openstreetmap.org/reverse'
        ),
        'user_agent' => env(
            'NOMINATIM_USER_AGENT',
            'PresensiPintar/1.0 (+'.env('APP_URL', 'http://localhost').')'
        ),
        'timeout_seconds' => 8,
        'cache_days' => 30,
    ],
];
