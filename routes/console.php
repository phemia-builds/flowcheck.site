<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mcp:token {email} {--name=AI assistant} {--write : Allow approving and rejecting requests}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();
    if (!$user) {
        $this->error("No user with email {$email}.");
        return 1;
    }
    $abilities = $this->option('write') ? ['mcp:read', 'mcp:write'] : ['mcp:read'];
    $token = $user->createToken($this->option('name'), $abilities)->plainTextToken;
    $this->info("Token for {$user->name} (" . implode(', ', $abilities) . '):');
    $this->line($token);
    $this->line('Endpoint: ' . rtrim(config('app.url'), '/') . '/api/mcp');
})->purpose('Create a personal access token for connecting an AI assistant over MCP');
