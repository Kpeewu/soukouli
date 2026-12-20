<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Supprime les notifications lues depuis longtemps pour garder la table légère.
 */
class PurgerNotifications extends Command
{
    protected $signature = 'notifications:purger {--jours=90 : Ancienneté minimale (en jours) des notifications lues à supprimer}';

    protected $description = 'Supprime les notifications lues depuis plus de N jours (90 par défaut)';

    public function handle(): int
    {
        $jours = max(1, (int) $this->option('jours'));

        $supprimees = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays($jours))
            ->delete();

        $this->info("{$supprimees} notification(s) lue(s) depuis plus de {$jours} jours supprimée(s).");

        return self::SUCCESS;
    }
}
