<?php

return [
    'notifications' => [
        // Set NOTIFY_BY_EMAIL=true once SMTP is configured in .env
        'mail' => env('NOTIFY_BY_EMAIL', false),
    ],

    'waitlist' => [
        // Comma-separated emails allowed to view and export waitlist sign-ups
        'admins' => array_filter(array_map('trim', explode(',', strtolower((string) env('WAITLIST_ADMINS', ''))))),
    ],
];
