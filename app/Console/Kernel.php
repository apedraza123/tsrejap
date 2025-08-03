<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\CancelarFichasVencidas::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        // Ejecutar todos los días a las 00:010
        $schedule->command('fichas:cancelar-vencidas')->dailyAt('00:02');
       // $schedule->command('fichas:cancelar-vencidas')->everyMinute();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
    }
}
