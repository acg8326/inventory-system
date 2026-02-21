<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Low Stock Alerts - Run daily at 9:00 AM
        $schedule->command('alerts:low-stock')
            ->dailyAt('09:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/low-stock-alerts.log'));

        // Due Date Reminders - Run daily at 8:00 AM
        // Sends reminders for invoices due in 3 days and includes overdue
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
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
