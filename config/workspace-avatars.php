<?php

declare(strict_types=1);

return [
    'admin_email' => env('GOOGLE_ADMIN_EMAIL'),

    'client_email' => env('GOOGLE_CLIENT_EMAIL'),

    'private_key' => env('GOOGLE_PRIVATE_KEY'),

    'domains' => array_filter(explode(',', (string) env('WORKSPACE_AVATARS_DOMAINS', ''))),

    'email_attribute' => env('WORKSPACE_AVATARS_EMAIL_ATTRIBUTE', 'email'),

    'timeout' => (int) env('WORKSPACE_AVATARS_TIMEOUT', 5),

    'cache' => [
        'store' => env('WORKSPACE_AVATARS_CACHE_STORE'),
        'hours' => (int) env('WORKSPACE_AVATARS_CACHE_HOURS', 24),
    ],
];
