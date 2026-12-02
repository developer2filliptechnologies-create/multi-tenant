<?php

return [
    'secret' => env('JWT_SECRET'),
    'issuer' => env('JWT_ISSUER', env('APP_URL')),
    'audience' => env('JWT_AUDIENCE', 'support-api'),
    'ttl_minutes' => (int) env('JWT_TTL_MINUTES', 15),
];
