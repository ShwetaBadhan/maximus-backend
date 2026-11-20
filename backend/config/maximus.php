<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'cv' => [
        'disk' => env('CV_DISK', 'cv'),
        'max_size_mb' => (int) env('CV_MAX_SIZE_MB', 5),
        'mimes' => ['pdf', 'doc', 'docx'],
    ],

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL', 'superadmin@maximus.test'),
        'password' => env('SUPER_ADMIN_PASSWORD', 'ChangeMe@123'),
    ],

    'verification' => [
        'link_ttl_minutes' => 60,
        'resend_throttle' => 6,
    ],

    'email' => [
        'tries' => (int) env('MAIL_TRIES', 3),
        'backoff' => [60, 300],
    ],
];
