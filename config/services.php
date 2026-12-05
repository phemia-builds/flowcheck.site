<?php

return [
    'notifications' => [
        // Set NOTIFY_BY_EMAIL=true once SMTP is configured in .env
        'mail' => env('NOTIFY_BY_EMAIL', false),
    ],
];
