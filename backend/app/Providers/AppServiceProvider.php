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
        // Event → Listener mappings
        Event::listen(\App\Events\LowStockDetected::class, \App\Listeners\SendLowStockNotification::class);
        Event::listen(\App\Events\InvoiceFinalized::class, \App\Listeners\HandleInvoiceFinalized::class);
        Event::listen(\App\Events\PasswordResetRequested::class, \App\Listeners\SendPasswordResetEmail::class);
        Event::listen(\App\Events\UserInvited::class, \App\Listeners\SendUserInviteEmail::class);
        Event::listen(\App\Events\TrialExpired::class, \App\Listeners\SendTrialExpiredNotification::class);

        // Rate limiting (migrated from RouteServiceProvider)
        RateLimiter::for('api', function (Request $request) {
            $limit = $request->user() ? 120 : 60;
            return Limit::perMinute($limit)->by($request->user()?->id ?: $request->ip());
        });
    }
}
