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
        // Tandai user yang tidak check-in & tidak ada pengajuan sebagai Absent (jam 00:30 setiap hari, untuk hari kemarin)
        $schedule->command('mknfroge:mark-absentees')
            ->dailyAt('00:30')
            ->withoutOverlapping()
            ->onOneServer();

        // Auto-flag aktivitas yang lewat target_date sebagai DELAYED (setiap pagi)
        $schedule->command('mknfroge:flag-delayed')
            ->dailyAt('06:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Reminder check-out untuk karyawan yang masih aktif tapi belum check-out (cek setiap 30 menit setelah jam 17:00)
        $schedule->command('mknfroge:checkout-reminder')
            ->cron('30 17,18,19 * * *')
            ->withoutOverlapping();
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
