<?php

namespace App\Services\Notifications\Notifiers;

use App\Notifications\AlerteNotification as A;

/**
 * Catalogue J : système (administrateurs).
 */
class SystemeNotifier extends Notifier
{
    /** J1 : échec d'une tâche planifiée (une alerte par tâche et par jour). */
    public function tacheEchouee(string $libelle, string $commande): void
    {
        $this->proteger(function () use ($libelle, $commande) {
            $this->envoyer($this->dest->admins(), A::make(
                'systeme.tache_echouee', 'systeme',
                'Tâche planifiée en échec',
                "La tâche « {$libelle} » ({$commande}) a échoué. Consultez son journal d'exécution.",
                route('crons.index'),
                'danger',
                'fa-exclamation-triangle'
            )->cle("tache-echouee:{$commande}:" . today()->toDateString()), false);
        });
    }

    /** J2 : tâche planifiée ayant effectivement traité des données. */
    public function tacheExecutee(string $libelle, string $resume): void
    {
        $this->proteger(function () use ($libelle, $resume) {
            $this->envoyer($this->dest->admins(), A::make(
                'systeme.tache_executee', 'systeme',
                "Tâche planifiée exécutée : {$libelle}",
                $resume,
                route('crons.index'),
                'success',
                'fa-check-circle'
            )->cle('tache-executee:' . md5($libelle . $resume . today()->toDateString())), false);
        });
    }
}
