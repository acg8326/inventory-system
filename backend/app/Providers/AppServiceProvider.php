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

        RateLimiter::for('api', function (Request $request) {
            $limit = $request->user() ? 120 : 60;
            return Limit::perMinute($limit)->by($request->user()?->id ?: $request->ip());
        });

        // Note: the AI assistant's send endpoint is rate-limited inline via
        // `throttle:20,1` on its route (see routes/api.php) — 20 requests per
        // minute per user — so it needs no named limiter here.
    }
}
