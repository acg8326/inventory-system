<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register custom route/alias middleware
        $middleware->alias([
            'load.org.settings' => \App\Http\Middleware\LoadOrgSettings::class,
            'module.guards'     => \App\Http\Middleware\ModuleGuards::class,
            'plan.gate'         => \App\Http\Middleware\PlanGate::class,
            'pricing.guards'    => \App\Http\Middleware\PricingGuards::class,
            'check.subscription'=> \App\Http\Middleware\CheckSubscription::class,
            'admin.only'        => \App\Http\Middleware\AdminOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
