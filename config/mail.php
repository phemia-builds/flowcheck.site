<?php

// Only what differs from Laravel's own mail defaults, which are merged in.
return [
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            // Laravel falls back to 2525, which Hostinger does not serve. 465 is
            // its SSL port, and Laravel picks smtps for it by itself.
            'port' => env('MAIL_PORT', 465),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            // Give up quickly rather than hang the request if mail is down.
            'timeout' => 15,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],
    ],
];
