<?php

// Only the keys set here override Laravel's defaults; everything else in the
// framework's app config still applies.
return [
    // Brand used across the app, PDFs and emails. Falls back to FlowCheck so
    // a server without APP_NAME never shows "Laravel".
    'name' => env('APP_NAME') ?: 'FlowCheck',

    'timezone' => env('APP_TIMEZONE', 'Africa/Lusaka'),
];
