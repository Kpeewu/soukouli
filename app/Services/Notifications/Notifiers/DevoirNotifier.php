<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\DevoirMaison;
use App\Notifications\AlerteNotification as A;

/**
 * Catalogue A : devoirs de maison.
 */
class DevoirNotifier extends Notifier
{
    /** A1 + A4 : nouveau devoir publié. */
    public function nouveau(DevoirMaison $devoir): void
    {
        $this->proteger(function () use ($devoir) {
            $devoir->loadMissing('cours.matiere', 'cours.classe', 'cours.professeur');
            $cours = $devoir->cours;

            $message = ($cours->matiere->intitule ?? 'Cours') . " : « {$devoir->titre} » à rendre le {$this->date($devoir->date_limite)}.";

            $this->envoyer($this->dest->elevesDeClasse($cours->classe_id), A::make(
                'devoir.nouveau', 'devoirs',
                'Nouveau devoir de maison',
                $message,
                route('espace-eleve.devoirs-maison'),
                'primary'
            ));

            $this->envoyerAuxParentsDeClasse($cours->classe_id, 'devoir.nouveau', 'Nouveau devoir de maison', $message, 'primary');

            // A4 : devoir publié par un tiers (secrétaire) dans le cours d'un professeur
            $profUserId = $cours->professeur?->user_id;
            if ($profUserId && $profUserId !== $devoir->created_by) {
                $this->envoyer($profUserId, A::make(
                    'devoir.publie_par_tiers', 'devoirs',
                    'Devoir publié dans votre cours',
                    "« {$devoir->titre} » a été publié en {$this->libelleCours($cours)} par " . (auth()->user()?->nomComplet() ?? 'le secrétariat') . '.',
                    route('devoir_maison.index')
                ));
            }
        });
    }

    /** A2 : devoir modifié. */
    public function modifie(DevoirMaison $devoir, ?string $ancienneDate): void
    {
        $this->proteger(function () use ($devoir, $ancienneDate) {
            $devoir->loadMissing('cours.matiere');
            $dateChangee = $ancienneDate && $ancienneDate !== $devoir->date_limite->toDateString();

            $titre = $dateChangee ? 'Date de rendu modifiée' : 'Devoir de maison modifié';
            $message = ($devoir->cours->matiere->intitule ?? 'Cours') . " : « {$devoir->titre} »"
                . ($dateChangee ? " est désormais à rendre le {$this->date($devoir->date_limite)}." : ' a été mis à jour.');

            $this->envoyer($this->dest->elevesDeClasse($devoir->cours->classe_id), A::make(
                'devoir.modifie', 'devoirs',
                $titre,
                $message,
                route('espace-eleve.devoirs-maison'),
                $dateChangee ? 'warning' : 'info'
            ));

            $this->envoyerAuxParentsDeClasse($devoir->cours->classe_id, 'devoir.modifie', $titre, $message, $dateChangee ? 'warning' : 'info');
        });
    }

    /** A3 : devoir supprimé (appelé avant la suppression). */
    public function supprime(DevoirMaison $devoir): void
    {
        $this->proteger(function () use ($devoir) {
            $devoir->loadMissing('cours.matiere');

            $message = ($devoir->cours->matiere->intitule ?? 'Cours') . " : « {$devoir->titre} » (à rendre le {$this->date($devoir->date_limite)}) a été retiré.";

            $this->envoyer($this->dest->elevesDeClasse($devoir->cours->classe_id), A::make(
                'devoir.supprime', 'devoirs',
                'Devoir de maison annulé',
                $message,
                route('espace-eleve.devoirs-maison'),
                'warning'
            ));

            $this->envoyerAuxParentsDeClasse($devoir->cours->classe_id, 'devoir.supprime', 'Devoir de maison annulé', $message, 'warning');
        });
    }

    /** A5 / A6 : rappel de rendu (cron). $quand = 'demain' | 'aujourdhui'. */
    public function rappel(DevoirMaison $devoir, string $quand): int
    {
        $total = 0;

        $this->proteger(function () use ($devoir, $quand, &$total) {
            $devoir->loadMissing('cours.matiere');
            $libelle = $quand === 'demain' ? 'demain' : "aujourd'hui";

            $message = ($devoir->cours->matiere->intitule ?? 'Cours') . " : « {$devoir->titre} » est à rendre {$libelle} ({$this->date($devoir->date_limite)}).";
            $cle = "rappel-devoir:{$devoir->id}:{$quand}:{$devoir->date_limite->toDateString()}";

            $total = $this->envoyer($this->dest->elevesDeClasse($devoir->cours->classe_id), A::make(
                'devoir.rappel', 'devoirs',
                "Devoir à rendre {$libelle}",
                $message,
                route('espace-eleve.devoirs-maison'),
                $quand === 'demain' ? 'warning' : 'danger',
                'fa-hourglass-half'
            )->cle($cle), false);

            $total += $this->envoyerAuxParentsDeClasse($devoir->cours->classe_id, 'devoir.rappel', "Devoir à rendre {$libelle}", $message,
                $quand === 'demain' ? 'warning' : 'danger', 'fa-hourglass-half', $cle);
        });

        return $total;
    }

    /**
     * Version parent d'un événement de devoir : un message par enfant de la classe (lien vers ses devoirs).
     */
    private function envoyerAuxParentsDeClasse(int $classeId, string $code, string $titre, string $message, string $couleur = 'info', ?string $icone = null, ?string $cle = null): int
    {
        $total = 0;

        foreach ($this->dest->elevesAvecParentsDeClasse($classeId) as $eleve) {
            $total += $this->envoyerAuxParents($eleve, $code, 'devoirs', $titre, $message, 'devoirs-maison', $couleur, $icone,
                $cle ? "{$cle}:eleve-{$eleve->id}" : null);
        }

        return $total;
    }
}
