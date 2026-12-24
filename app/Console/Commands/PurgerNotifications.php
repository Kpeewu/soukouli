<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Supprime les notifications lues depuis longtemps pour garder la table légère.
 * Les comptes parents reçoivent trois fois plus de messages (père, mère, tuteur) :
 * leurs notifications lues sont purgées plus tôt.
 */
class PurgerNotifications extends Command
{
    protected $signature = 'notifications:purger
        {--jours=90 : Ancienneté minimale (en jours) des notifications lues à supprimer}
        {--jours-parents=30 : Ancienneté minimale (en jours) des notifications lues des comptes parents}';

    protected $description = 'Supprime les notifications lues depuis plus de N jours (90 par défaut, 30 pour les comptes parents)';

    public function handle(): int
    {
        $jours = max(1, (int) $this->option('jours'));
        $joursParents = max(1, (int) $this->option('jours-parents'));

        $type = (new User)->getMorphClass();
        $parents = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'parent')
            ->select('model_has_roles.model_id');

        $supprimeesParents = DB::table('notifications')
            ->where('notifiable_type', $type)
            ->whereIn('notifiable_id', $parents)
            ->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays($joursParents))
            ->delete();

        $supprimees = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays($jours))
            ->delete();

        $this->info("{$supprimees} notification(s) lue(s) depuis plus de {$jours} jours supprimée(s), "
            . "{$supprimeesParents} notification(s) lue(s) de parents depuis plus de {$joursParents} jours supprimée(s).");

        return self::SUCCESS;
    }
}
