<?php

return [
    'login' => [
        // Only read environment variables here. Do not call app()->environment()
        // while configuration files are being loaded.
        'email' => env('OWNER_LOGIN_EMAIL'),
        'password_hash' => env('OWNER_LOGIN_PASSWORD_HASH'),
        'name' => env('OWNER_LOGIN_NAME', 'Jamal Pratama'),
    ],
];
