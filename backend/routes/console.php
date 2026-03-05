<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
|
| All scheduled times are in Asia/Manila timezone.
| Cron on server: * * * * * cd /var/www/app/backend && php artisan schedule:run >> /dev/null 2>&1
|
*/

Schedule::timezone('Asia/Manila');

Schedule::command('subscription:check-expired')
    ->daily()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/subscription-checks.log'));

Schedule::command('alerts:due-date --days=3 --include-overdue')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/due-date-reminders.log'));

Schedule::command('alerts:overdue-invoices')
    ->dailyAt('08:30')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/overdue-invoices.log'));

Schedule::command('trial:send-funnel-emails')
    ->dailyAt('09:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/trial-funnel.log'));

Schedule::command('alerts:low-stock')
    ->dailyAt('10:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/low-stock-alerts.log'));

Schedule::command('alerts:due-date --days=1')
    ->dailyAt('14:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/due-date-reminders.log'));
