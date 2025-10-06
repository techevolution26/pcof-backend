<?php
namespace App\Console;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
class Kernel extends ConsoleKernel
{
   protected function schedule(Schedule $schedule)
{
    $schedule->command('admin:refresh-summary')->everyFiveMinutes()->withoutOverlapping();
}

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
    }
}
