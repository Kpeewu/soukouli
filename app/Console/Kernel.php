<?php

namespace App\Console;

use App\Console\Commands\EnvoyerRappelsNotifications;
use App\Console\Commands\NouvelleAnneeScolaire;
use App\Console\Commands\PassageEleves;
use App\Console\Commands\PurgerNotifications;
use App\Services\CronScheduleService;
use App\Services\Notifications\Notifiers\SystemeNotifier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command(NouvelleAnneeScolaire::class)->everyFiveMinutes()->when(function () {
                 return CronScheduleService::isEnabledThisMonth(
                     CronScheduleService::KEY_ANNEE_ENABLED,
                     CronScheduleService::KEY_ANNEE_MONTH,
                     8
                 );
             })->sendOutputTo(storage_path('logs/nouvelleAnneeSchedule.log'))->withoutOverlapping()
             ->onFailure(fn () => app(SystemeNotifier::class)->tacheEchouee('Passage à la nouvelle année scolaire', 'anneeScolaire:change'));

        $schedule->command(PassageEleves::class)->everyTenMinutes()->when(function () {
                 return CronScheduleService::isEnabledThisMonth(
                     CronScheduleService::KEY_PASSAGE_ENABLED,
                     CronScheduleService::KEY_PASSAGE_MONTH,
                     8,
                     false
                 );
             })->sendOutputTo(storage_path('logs/passageElevesSchedule.log'))->withoutOverlapping()
             ->onFailure(fn () => app(SystemeNotifier::class)->tacheEchouee('Passage des élèves en classe supérieure', 'eleves:passage'));

        // Rappels de notifications (devoirs, évaluations, frais, salaires, année, examens...)
        $schedule->command(EnvoyerRappelsNotifications::class)->dailyAt('07:00')->when(function () {
                 return CronScheduleService::isEnabled(CronScheduleService::KEY_RAPPELS_ENABLED);
             })->sendOutputTo(storage_path('logs/notificationsRappels.log'))->withoutOverlapping()
             ->onFailure(fn () => app(SystemeNotifier::class)->tacheEchouee('Rappels de notifications', 'notifications:rappels'));

        // Purge des notifications lues depuis plus de 90 jours
        $schedule->command(PurgerNotifications::class)->weeklyOn(0, '03:00')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
