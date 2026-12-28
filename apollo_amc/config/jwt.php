<?php

/*
| Admin and company tokens are separated by BOTH audience and signing secret,
| so a company token can never verify as an admin token (docs/08 D1).
*/
return [
    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost')),
    'algorithm' => 'HS256',
    'access_ttl' => (int) env('JWT_ACCESS_TTL', 900),           // seconds (15 min)
    'refresh_ttl_days' => (int) env('JWT_REFRESH_TTL_DAYS', 30),
    'leeway' => (int) env('JWT_LEEWAY', 30),                     // clock-skew seconds
    'session_cache_seconds' => 60,

    'audiences' => [
        'company' => [
            'aud' => 'apollo-amc:company',
            'secret' => env('JWT_COMPANY_SECRET'),
            'refresh_cookie' => 'amc_rt',
            'csrf_cookie' => 'amc_csrf',
            'cookie_path' => '/api/v1/auth',
        ],
        'admin' => [
            'aud' => 'apollo-amc:admin',
            'secret' => env('JWT_ADMIN_SECRET'),
            'refresh_cookie' => 'amc_admin_rt',
            'csrf_cookie' => 'amc_admin_csrf',
            'cookie_path' => '/api/v1/admin/auth',
        ],
    ],

    'cookies' => [
        'secure' => (bool) env('AUTH_COOKIE_SECURE', true),
        'domain' => env('AUTH_COOKIE_DOMAIN') ?: null,
        'same_site' => 'strict',
    ],

    'login' => [
        'max_attempts_per_minute' => 5,
        'lockout_failures' => 10,
        'lockout_minutes' => 15,
    ],
];
