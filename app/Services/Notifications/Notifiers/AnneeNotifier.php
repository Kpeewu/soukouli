<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Promotion;
use App\Models\User;
use App\Notifications\AlerteNotification as A;

/**
 * Catalogue G : année scolaire et cycle de vie (génération, activation, passage, périodes).
 */
class AnneeNotifier extends Notifier
{
    /** G1 : année suivante générée, à activer. */
    public function anneeGeneree(AnneeScolaire $annee, bool $parCron = false): void
    {
        $this->proteger(function () use ($annee, $parCron) {
            $this->envoyer($this->dest->roles(['admin', 'directeur_general']), A::make(
                'annee.generee', 'annee',
                'Nouvelle année scolaire générée',
                "L'année scolaire {$annee->annee} a été créée" . ($parCron ? ' automatiquement' : '')
                    . " (pas encore active). Effectuez le passage des élèves puis activez-la.",
                route('annees-scolaires.index'),
                'primary',
                'fa-calendar-plus'
            )->cle("annee-generee:{$annee->id}"));
        });
    }

    /** G2 : nouvelle année activée — tout le personnel et les élèves inscrits pour cette année. */
    public function anneeActivee(AnneeScolaire $annee): void
    {
        $this->proteger(function () use ($annee) {
            $notification = A::make(
                'annee.activee', 'annee',
                'Bonne rentrée !',
                "L'année scolaire {$annee->annee} est désormais l'année en cours.",
                route('dashboard'),
                'success',
                'fa-graduation-cap'
            )->cle("annee-activee:{$annee->id}");

            $this->envoyer([
                User::whereHas('roles')->whereDoesntHave('roles', fn ($q) => $q->where('name', 'eleve')),
                $this->dest->elevesDuCycle(null, $annee),
            ], $notification);
        });
    }

    /** G3 : rappel, l'année générée n'est toujours pas activée (cron hebdomadaire). */
    public function rappelActivation(AnneeScolaire $annee): int
    {
        $total = 0;

        $this->proteger(function () use ($annee, &$total) {
            $total = $this->envoyer($this->dest->roles(['admin', 'directeur_general']), A::make(
                'annee.rappel_activation', 'annee',
                'Année scolaire à activer',
                "L'année scolaire {$annee->annee} est prête mais n'est pas encore active. Pensez à faire le passage des élèves puis à l'activer.",
                route('annees-scolaires.index'),
                'warning',
                'fa-exclamation-triangle'
            )->cle("rappel-activation:{$annee->id}:" . now()->format('o-W')), false);
        });

        return $total;
    }

    /**
     * G4 + G5 : passage d'une classe (décisions par élève + résumé à la direction du cycle).
     *
     * @param  array<int, array{eleve: \App\Models\Eleve, decision: string, niveau: ?string}>  $decisions
     */
    public function passageClasse(Classe $classe, AnneeScolaire $nouvelleAnnee, array $decisions, array $stats): void
    {
        $this->proteger(function () use ($classe, $nouvelleAnnee, $decisions, $stats) {
            foreach ($decisions as $d) {
                $this->notifierDecision($d['eleve']->user_id, $d['decision'], $d['niveau'], $nouvelleAnnee);
            }

            $classe->loadMissing('promotion.cycle');
            $this->envoyer($this->dest->parRole('directeur', $classe->promotion->cycle ?? null), A::make(
                'passage.resume', 'annee',
                "Passage effectué — {$classe->nom}",
                "{$stats['nb_passes']} admis en classe supérieure, {$stats['nb_redoublants']} redoublant(s), {$stats['nb_diplomes']} fin(s) de scolarité"
                    . (($stats['nb_erreurs'] ?? 0) > 0 ? ", {$stats['nb_erreurs']} erreur(s)." : '.'),
                route('passage.index'),
                ($stats['nb_erreurs'] ?? 0) > 0 ? 'warning' : 'success',
                'fa-level-up-alt'
            )->cle("passage-resume:{$classe->id}:{$nouvelleAnnee->id}"));
        });
    }

    /** G4 : passage manuel d'élèves sélectionnés (EleveController::passageAnneeSup). */
    public function passageManuel(iterable $eleves, string $niveau, AnneeScolaire $nouvelleAnnee): void
    {
        $this->proteger(function () use ($eleves, $niveau, $nouvelleAnnee) {
            foreach ($eleves as $eleve) {
                $this->notifierDecision($eleve->user_id, 'passe', $niveau, $nouvelleAnnee);
            }
        });
    }

    /** G6 : changement de découpage (trimestres ↔ semestres) d'un niveau. */
    public function periodeChangee(Promotion $promotion, string $nouveauType): void
    {
        $this->proteger(function () use ($promotion, $nouveauType) {
            $promotion->loadMissing('cycle', 'classes');
            $libelle = $nouveauType === 'semestre' ? 'semestres' : 'trimestres';

            $this->envoyer([
                $this->dest->parRole(['directeur', 'secretaire'], $promotion->cycle),
                ...$promotion->classes->map(fn ($c) => $this->dest->professeursDeClasse($c))->all(),
            ], A::make(
                'annee.periode', 'annee',
                'Découpage de l\'année modifié',
                "Le niveau {$promotion->libelleComplet} est désormais organisé en {$libelle}.",
                route('dashboard'),
                'info',
                'fa-calendar-alt'
            ));
        });
    }

    private function notifierDecision(?int $userId, string $decision, ?string $niveau, AnneeScolaire $annee): void
    {
        if (!$userId) {
            return;
        }

        [$titre, $message, $couleur] = match ($decision) {
            'passe' => ['Passage en classe supérieure', "Félicitations ! Vous passez en {$niveau} pour l'année {$annee->annee}.", 'success'],
            'redouble' => ['Décision de fin d\'année', "Vous reprenez la classe de {$niveau} pour l'année {$annee->annee}. Courage !", 'warning'],
            default => ['Fin de scolarité', 'Félicitations, vous avez achevé votre scolarité dans l\'établissement !', 'success'],
        };

        $this->envoyer($userId, A::make(
            'passage.decision', 'annee',
            $titre,
            $message,
            route('espace-eleve.index'),
            $couleur,
            'fa-level-up-alt'
        )->cle("passage-decision:{$userId}:{$annee->id}"));
    }
}
