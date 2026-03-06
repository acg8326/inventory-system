<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Event mappings (migrated from EventServiceProvider)
        Event::listen(
            \App\Events\LowStockDetected::class,
            \App\Listeners\SendLowStockNotification::class,
        );

        Event::listen(
            \App\Events\InvoiceOverdueDetected::class,
            \App\Listeners\SendOverdueInvoiceNotification::class,
        );

        Event::listen(
            \App\Events\PasswordResetRequested::class,
            \App\Listeners\SendPasswordResetEmail::class,
        );

        // Rate limiting (migrated from RouteServiceProvider)
        RateLimiter::for('api', function (Request $request) {
            $limit = $request->user() ? 120 : 60;
            return Limit::perMinute($limit)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('sensitive', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });
    }
}
