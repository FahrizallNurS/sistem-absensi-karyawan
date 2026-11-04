<?php

$proxies = env('TRUSTED_PROXIES', '127.0.0.1,::1');

return [
    'proxies' => is_string($proxies) && $proxies !== '*'
        ? array_values(array_filter(array_map('trim', explode(',', $proxies))))
        : $proxies,
];