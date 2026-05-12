<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Jobs\ExpirePendingReservations;
use App\Jobs\CreateDailyCleaningTasks;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Axe 2 : job d'escalade automatique des pannes, toutes les heures.
        $schedule->command('maintenance:escalate-pannes')->hourly();

        // Axe 3 : rapport journalier housekeeping, chaque jour à 23h (rapport du jour).
        $schedule->command('housekeeping:generate-daily-report')->dailyAt('23:00');

        // Expiration automatique des réservations en attente (blocage formulaire public).
        $schedule->job(new ExpirePendingReservations())->everyFiveMinutes();

        // Création des tâches de nettoyage quotidien (chambres occupées), chaque jour à 08h00.
        $schedule->job(new CreateDailyCleaningTasks())->dailyAt('08:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        if (file_exists(base_path('routes/console.php'))) {
            require base_path('routes/console.php');
        }
    }
}

