<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\ApplyEmailSettings::class, \App\Http\Middleware\ApplyPaymentSettings::class, \App\Http\Middleware\PreventPrivateCaching::class, \App\Http\Middleware\RecordVisitor::class, \App\Http\Middleware\SearchIndexing::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['pawapay_token', 'momo_user', 'momo_key', 'momo_subscription', 'smtp_password']);
    })->create();
