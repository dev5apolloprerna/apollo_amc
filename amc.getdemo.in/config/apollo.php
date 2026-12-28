<?php

return [
    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/'),
    'default_timezone' => 'Asia/Kolkata',
    'default_currency' => 'INR',
    'password_reset_minutes' => 60,
    'email_verification_hours' => 48,
    'pagination' => ['default' => 20, 'max' => 100],

    // Apollo Infotech's own Razorpay account (SaaS subscriptions). Leave empty in local
    // development to use the built-in payment simulator (APP_ENV=local only).
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => 'https://api.razorpay.com/v1',
        // LOCAL TESTING ONLY: skip SSL verification when an antivirus/proxy intercepts HTTPS.
        // Honoured only when APP_ENV=local AND the key is a rzp_test_ key; ignored everywhere else.
        'local_skip_ssl_verify' => (bool) env('RAZORPAY_LOCAL_SKIP_SSL_VERIFY', false),
    ],

    // WhatsApp Business (Meta Cloud API). Each company connects its own number in Settings → WhatsApp.
    'whatsapp' => [
        'graph_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com/v21.0'),
        'timeout' => 15,
        // LOCAL TESTING ONLY (APP_ENV=local): skip SSL verification when antivirus intercepts HTTPS.
        'local_skip_ssl_verify' => (bool) env('WHATSAPP_LOCAL_SKIP_SSL_VERIFY', env('RAZORPAY_LOCAL_SKIP_SSL_VERIFY', false)),
    ],

    // Backups (php artisan apollo:backup). Disk "local" = storage/app/private/backups.
    'backup' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
        'mysqldump' => env('BACKUP_MYSQLDUMP_PATH'),
        'include_files' => (bool) env('BACKUP_INCLUDE_FILES', true),
    ],

    // Mobile app: push notifications through Firebase Cloud Messaging (HTTP v1). Optional.
    'push' => [
        // Absolute path to the Firebase service-account JSON (Project settings → Service accounts → Generate key).
        'firebase_credentials' => env('FIREBASE_CREDENTIALS'),
    ],

    // Shown to the mobile app on start (forces an update when below min_version).
    'mobile' => [
        'min_version' => env('MOBILE_MIN_VERSION', '1.0.0'),
        'latest_version' => env('MOBILE_LATEST_VERSION', '1.0.0'),
        'update_url' => env('MOBILE_UPDATE_URL'),
    ],
];
