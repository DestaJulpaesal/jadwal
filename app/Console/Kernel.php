<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('app:send-daily-digest')->everyMinute()->withoutOverlapping();
        $schedule->command('app:send-scheduled-reminders')->everyMinute()->withoutOverlapping();
        $schedule->command('app:send-weekly-summary')->everyMinute()->withoutOverlapping();
        $schedule->command('app:generate-recurring-transactions')->everyMinute()->withoutOverlapping();
        $schedule->command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
        $schedule->command('app:backup-database')->dailyAt('02:30')->onOneServer()->withoutOverlapping();
        $schedule->command('app:backup-status')->dailyAt('03:30')->onOneServer()->withoutOverlapping();
        $schedule->command('app:prune-stale-data')->dailyAt('03:00')->withoutOverlapping();
        $schedule->command('tasks:purge-deleted')->dailyAt('04:00')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
