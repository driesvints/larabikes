<?php

use App\Http\Middleware\CheckAccessToken;
use App\Http\Middleware\RequireVerifiedEmail;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->authenticateSessions();
        $middleware->web(append: [RequireVerifiedEmail::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireVerifiedEmail::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, CheckAccessToken::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'token']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*', 'mcp', 'oauth/register') || $request->expectsJson(),
        );
    })->create();
