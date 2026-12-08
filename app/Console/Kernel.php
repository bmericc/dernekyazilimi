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
        // Birthday greetings and reminders; each is off until turned on in its settings.
        $schedule->command('notices:send')->dailyAt('10:00')->withoutOverlapping();

        // Revocation lists for the signatures of received packages (see SignatureCheck).
        $schedule->command('signatures:refresh-crls')->everySixHours()->withoutOverlapping();

        // Card payments whose payer did not come back from the gateway's page.
        $schedule->command('payments:check-cards')->everyFiveMinutes()->withoutOverlapping();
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
