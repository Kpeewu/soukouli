<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Professeur;
use App\Models\SeanceEmploiDuTemps;
use App\Notifications\AlerteNotification as A;

/**
 * Catalogue F : emploi du temps et cours.
 */
class EdtNotifier extends Notifier
{
    /** Nombre de créneaux (cours et devoirs) de l'emploi du temps d'une classe. */
    public static function nombreCreneaux(Classe $classe): int
    {
        return SeanceEmploiDuTemps::where(function ($q) use ($classe) {
            $q->whereHas('cours', fn ($c) => $c->where('classe_id', $classe->id))
                ->orWhere('classe_id', $classe->id);
        })->count();
    }

    /**
     * Après un ajout de créneau(x) : création si la classe n'avait aucun créneau avant, modification sinon.
     */
    public function apresAjout(Classe $classe, int $creneauxAvant, ?Cours $cours = null): void
    {
        $creneauxAvant === 0 ? $this->cree($classe) : $this->modifie($classe, $cours);
    }

    /** F1 : emploi du temps créé pour une classe. */
    public function cree(Classe $classe): void
    {
        $this->proteger(function () use ($classe) {
            $this->envoyer($this->dest->elevesDeClasse($classe), A::make(
                'edt.cree', 'edt',
                'Emploi du temps disponible',
                "L'emploi du temps de la classe {$classe->nom} est disponible.",
                route('espace-eleve.emploi-du-temps'),
                'primary'
            )->cle("edt-cree:{$classe->id}:" . today()->toDateString()));

            $this->envoyer($this->dest->professeursDeClasse($classe), A::make(
                'edt.cree', 'edt',
                'Emploi du temps disponible',
                "L'emploi du temps de la classe {$classe->nom} a été établi. Consultez vos créneaux.",
                route('emploi_du_temps.mine'),
                'primary'
            )->cle("edt-cree:{$classe->id}:" . today()->toDateString()));
        });
    }

    /**
     * F2 : emploi du temps modifié. Une seule notification par classe et par jour et par
     * destinataire, pour ne pas en envoyer une à chaque créneau déplacé.
     */
    public function modifie(Classe $classe, ?Cours $cours = null): void
    {
        $this->proteger(function () use ($classe, $cours) {
            $cle = "edt-modifie:{$classe->id}:" . today()->toDateString();

            $this->envoyer($this->dest->elevesDeClasse($classe), A::make(
                'edt.modifie', 'edt',
                'Emploi du temps modifié',
                "L'emploi du temps de la classe {$classe->nom} a été modifié.",
                route('espace-eleve.emploi-du-temps'),
                'warning'
            )->cle($cle));

            if ($cours) {
                $this->envoyer($this->dest->professeurDuCours($cours), A::make(
                    'edt.modifie', 'edt',
                    'Emploi du temps modifié',
                    "Vos créneaux en {$this->libelleCours($cours)} ont été modifiés.",
                    route('emploi_du_temps.mine'),
                    'warning'
                )->cle($cle));
            }
        });
    }

    /** F3 / F4 : cours attribué à un professeur (nouvelle attribution ou réattribution). */
    public function coursAttribue(Cours $cours, ?int $ancienProfesseurId): void
    {
        if ((int) $ancienProfesseurId === (int) $cours->professeur_id) {
            return;
        }

        $this->proteger(function () use ($cours, $ancienProfesseurId) {
            $cours->loadMissing('matiere', 'classe', 'professeur.user');
            $libelle = $this->libelleCours($cours);
            $nouveau = $cours->professeur;

            if ($nouveau) {
                $this->envoyer($this->dest->professeur($nouveau), A::make(
                    'cours.attribue', 'edt',
                    'Nouveau cours attribué',
                    "Le cours de {$libelle} vous a été attribué.",
                    route('emploi_du_temps.mine'),
                    'primary',
                    'fa-chalkboard-teacher'
                ));
            }

            if ($ancienProfesseurId && ($ancien = Professeur::find($ancienProfesseurId))) {
                $this->envoyer($this->dest->professeur($ancien), A::make(
                    'cours.retire', 'edt',
                    'Cours réattribué',
                    "Le cours de {$libelle} a été confié à " . ($nouveau?->user?->nomComplet() ?? 'un autre enseignant') . '.',
                    route('emploi_du_temps.mine'),
                    'warning',
                    'fa-chalkboard-teacher'
                ));

                // Les élèves ne sont prévenus que d'un changement d'enseignant (pas d'une première attribution)
                if ($nouveau) {
                    $this->envoyer($this->dest->elevesDeClasse($cours->classe_id), A::make(
                        'cours.changement_professeur', 'edt',
                        "Changement d'enseignant",
                        ($cours->matiere->intitule ?? 'Cours') . ' : votre nouvel enseignant est ' . ($nouveau->user?->nomComplet() ?? 'désigné') . '.',
                        route('espace-eleve.emploi-du-temps'),
                        'info',
                        'fa-chalkboard-teacher'
                    ));
                }
            }
        });
    }
}
