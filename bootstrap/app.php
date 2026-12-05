<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [\App\Http\Middleware\TrackSiteVisit::class]);
        $middleware->alias([
            'org.scoped' => \App\Http\Middleware\OrganisationScoped::class,
            'mfa.check'  => \App\Http\Middleware\CheckMfa::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API and MCP clients always get JSON errors, never a login redirect.
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
