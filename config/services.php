<?php

return [
    'notifications' => [
        // Set NOTIFY_BY_EMAIL=true once SMTP is configured in .env
        'mail' => env('NOTIFY_BY_EMAIL', false),
    ],

    'platform' => [
        // People who run this platform: see Site activity and pilot requests and
        // get alerts. Comma-separated emails; WAITLIST_ADMINS also counts.
        'admins' => array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower(
            env('PLATFORM_ADMINS', '') . ',' . env('WAITLIST_ADMINS', '')
        )))))),
        // Alert for each new visitor (once per visitor per day), up to this many a day.
        'visitor_alerts' => env('VISITOR_ALERTS', true),
        'max_visitor_alerts_per_day' => (int) env('MAX_VISITOR_ALERTS_PER_DAY', 50),
    ],

    'waitlist' => [
        // Comma-separated emails allowed to view and export waitlist sign-ups
        'admins' => array_filter(array_map('trim', explode(',', strtolower((string) env('WAITLIST_ADMINS', ''))))),
    ],
];
