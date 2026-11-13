<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'two_factor_required' => \App\Http\Middleware\EnsureTwoFactorIsEnabled::class,
            'consent_active' => \App\Http\Middleware\EnsureActiveConsent::class,
            'perfil' => \App\Http\Middleware\EnsurePerfil::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\LogPasswordResetOutcome::class,
            \App\Http\Middleware\EnsureHttps::class,
            \App\Http\Middleware\LogTwoFactorOutcome::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();