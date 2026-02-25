<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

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
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        // Low Stock Alerts - Run daily at 9:00 AM
        $schedule->command('alerts:low-stock')
            ->dailyAt('09:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/low-stock-alerts.log'));

        // Due Date Reminders - Run daily at 8:00 AM
        $schedule->command('alerts:due-date --days=3 --include-overdue')
            ->dailyAt('08:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/due-date-reminders.log'));

        // Additional reminder for invoices due tomorrow - Run at 2:00 PM
        $schedule->command('alerts:due-date --days=1')
            ->dailyAt('14:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/due-date-reminders.log'));

        // Check for expired trials - Run daily at midnight
        $schedule->command('subscription:check-expired')
            ->daily()
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/subscription-checks.log'));

        // Overdue Invoices - Run daily at 9:30 AM
        $schedule->command('alerts:overdue-invoices')
            ->dailyAt('09:30')
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/overdue-invoices.log'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
