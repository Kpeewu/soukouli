<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Assiduite;
use App\Models\Eleve;
use App\Models\Professeur;
use App\Models\Retard;
use App\Models\Setting;
use App\Notifications\AlerteNotification as A;
use Illuminate\Support\Carbon;

/**
 * Catalogue C : assiduité des élèves, discipline et pointage des enseignants.
 */
class AssiduiteNotifier extends Notifier
{
    public const SETTING_SEUIL_ABSENCES = 'notif_seuil_absences_heures';
    public const SEUIL_ABSENCES_DEFAUT = 10;

    /** C1 + C4 : absence enregistrée, puis contrôle du seuil d'absences. */
    public function absence(Absence $absence): void
    {
        $this->proteger(function () use ($absence) {
            $absence->loadMissing('assiduite.eleve');
            $eleve = $absence->assiduite?->eleve;
            if (!$eleve) {
                return;
            }

            $this->envoyer($this->dest->eleve($eleve), A::make(
                'assiduite.absence', 'assiduite',
                'Absence enregistrée',
                "Une absence de {$absence->nombre_heure} h a été enregistrée le {$this->date(Carbon::parse($absence->date))}{$this->motif($absence->justification)}.",
                route('espace-eleve.index'),
                'warning',
                'fa-user-times'
            ));

            $this->envoyerAuxParents($eleve, 'assiduite.absence', 'assiduite',
                'Absence enregistrée',
                "Absence de {$absence->nombre_heure} h le {$this->date(Carbon::parse($absence->date))}{$this->motif($absence->justification)}.",
                'enfant', 'warning', 'fa-user-times', null, '#assiduite');

            $this->controlerSeuilAbsences($eleve, (float) $absence->nombre_heure);
        });
    }

    /** C2 : retard enregistré. */
    public function retard(Retard $retard): void
    {
        $this->proteger(function () use ($retard) {
            $retard->loadMissing('assiduite.eleve');
            $eleve = $retard->assiduite?->eleve;
            if (!$eleve) {
                return;
            }

            $heure = $retard->heure_arrive ? ' (arrivée à ' . substr((string) $retard->heure_arrive, 0, 5) . ')' : '';

            $this->envoyer($this->dest->eleve($eleve), A::make(
                'assiduite.retard', 'assiduite',
                'Retard enregistré',
                "Un retard a été enregistré le {$this->date(Carbon::parse($retard->date))}{$heure}{$this->motif($retard->justification)}.",
                route('espace-eleve.index'),
                'warning',
                'fa-clock'
            ));

            $this->envoyerAuxParents($eleve, 'assiduite.retard', 'assiduite',
                'Retard enregistré',
                "Retard le {$this->date(Carbon::parse($retard->date))}{$heure}{$this->motif($retard->justification)}.",
                'enfant', 'warning', 'fa-clock', null, '#assiduite');
        });
    }

    /**
     * C3 : avertissement ou blâme nouvellement attribué.
     *
     * @param  array|null  $ancien  comportement avant mise à jour (['avertissement' => [...], 'blame' => [...]])
     */
    public function comportement(Assiduite $assiduite, ?array $ancien, array $nouveau): void
    {
        $this->proteger(function () use ($assiduite, $ancien, $nouveau) {
            $assiduite->loadMissing('eleve', 'trimestre');
            $eleve = $assiduite->eleve;
            if (!$eleve) {
                return;
            }

            $sanctions = [];
            foreach (['avertissement' => 'Avertissement', 'blame' => 'Blâme'] as $type => $libelle) {
                foreach (['Travail', 'Discipline'] as $motif) {
                    if (!empty($nouveau[$type][$motif]) && empty($ancien[$type][$motif])) {
                        $sanctions[] = "{$libelle} ({$motif})";
                    }
                }
            }

            if (!$sanctions) {
                return;
            }

            $liste = implode(', ', $sanctions);
            $periode = $assiduite->trimestre?->intitule ? ' — ' . substr($assiduite->trimestre->intitule, 0, 11) : '';

            $this->envoyer($this->dest->eleve($eleve), A::make(
                'assiduite.sanction', 'assiduite',
                count($sanctions) > 1 ? 'Sanctions disciplinaires' : 'Sanction disciplinaire',
                "Vous avez reçu : {$liste}{$periode}.",
                route('espace-eleve.index'),
                'danger',
                'fa-gavel'
            ));

            $this->envoyerAuxParents($eleve, 'assiduite.sanction', 'assiduite',
                count($sanctions) > 1 ? 'Sanctions disciplinaires' : 'Sanction disciplinaire',
                "Sanction attribuée : {$liste}{$periode}. N'hésitez pas à prendre contact avec l'établissement.",
                'enfant', 'danger', 'fa-gavel', null, '#assiduite');

            $classe = $eleve->getClasseActuelle();
            $this->envoyer($this->dest->parRole('directeur', $this->dest->cycleDeClasse($classe)), A::make(
                'assiduite.sanction_direction', 'assiduite',
                'Sanction disciplinaire attribuée',
                "{$eleve->nom} {$eleve->prenom}" . ($classe ? " ({$classe->nom})" : '') . " : {$liste}{$periode}.",
                $classe ? route('assiduite.index', ['eleve' => $eleve, 'classe' => $classe]) : null,
                'danger',
                'fa-gavel'
            ));
        });
    }

    /** C5 : pointages saisis par un vacataire, en attente de validation. */
    public function pointagesEnAttente(Professeur $professeur, int $nombre, Carbon $semaine): void
    {
        if ($nombre <= 0) {
            return;
        }

        $this->proteger(function () use ($professeur, $nombre, $semaine) {
            $professeur->loadMissing('user');

            $this->envoyer($this->validateursPointage($professeur), A::make(
                'pointage.en_attente', 'assiduite',
                'Pointages à valider',
                ($professeur->user?->nomComplet() ?? 'Un enseignant') . " a saisi {$nombre} pointage(s) pour la semaine du {$this->date($semaine)}.",
                route('pointage.saisie', ['professeur' => $professeur, 'semaine' => $semaine->toDateString()]),
                'warning',
                'fa-clipboard-check'
            ));
        });
    }

    /** C6 : pointages validés. */
    public function pointagesValides(Professeur $professeur, int $nombre): void
    {
        if ($nombre <= 0) {
            return;
        }

        $this->proteger(function () use ($professeur, $nombre) {
            $this->envoyer($this->dest->professeur($professeur), A::make(
                'pointage.valide', 'assiduite',
                'Pointages validés',
                "{$nombre} de vos pointages ont été validés par " . (auth()->user()?->nomComplet() ?? 'la comptabilité') . '.',
                route('pointage.bilan', ['professeur' => $professeur]),
                'success',
                'fa-clipboard-check'
            ));
        });
    }

    /** C7 : rappel de fin de mois, pointages non validés (cron). */
    public function rappelPointagesNonValides(Professeur $professeur, int $nombre, Carbon $mois): int
    {
        $total = 0;

        $this->proteger(function () use ($professeur, $nombre, $mois, &$total) {
            $professeur->loadMissing('user');

            $total = $this->envoyer($this->validateursPointage($professeur), A::make(
                'pointage.rappel', 'assiduite',
                'Pointages en attente de validation',
                ($professeur->user?->nomComplet() ?? 'Un enseignant') . " a {$nombre} pointage(s) non validé(s) en "
                    . $mois->translatedFormat('F Y') . '. Ils bloquent le paiement de son salaire.',
                route('pointage.bilan', ['professeur' => $professeur, 'mois' => $mois->format('Y-m')]),
                'danger',
                'fa-exclamation-triangle'
            )->cle("rappel-pointages:{$professeur->id}:{$mois->format('Y-m')}"), false);
        });

        return $total;
    }

    /**
     * C4 : prévient l'élève, les surveillants et la direction du cycle quand le cumul
     * d'heures d'absence de l'année franchit le seuil (une seule fois par année).
     */
    private function controlerSeuilAbsences(Eleve $eleve, float $ajout): void
    {
        $seuil = (float) Setting::get(self::SETTING_SEUIL_ABSENCES, self::SEUIL_ABSENCES_DEFAUT);
        $annee = AnneeScolaire::getAnneeScolaire();
        if ($seuil <= 0 || !$annee) {
            return;
        }

        $total = (float) Absence::whereHas('assiduite', fn ($q) => $q->where('eleve_id', $eleve->id)
            ->whereHas('trimestre.promotion', fn ($p) => $p->where('annee_scolaire_id', $annee->id)))
            ->sum('nombre_heure');

        if ($total < $seuil || ($total - $ajout) >= $seuil) {
            return;
        }

        $cle = "seuil-absences:{$eleve->id}:{$annee->id}";
        $classe = $eleve->getClasseActuelle();
        $totalAffiche = rtrim(rtrim(number_format($total, 1, ',', ''), '0'), ',');

        $this->envoyer($this->dest->eleve($eleve), A::make(
            'assiduite.seuil', 'assiduite',
            "Seuil d'absences atteint",
            "Vous cumulez {$totalAffiche} h d'absence cette année (seuil : {$seuil} h). Merci de régulariser votre assiduité.",
            route('espace-eleve.index'),
            'danger',
            'fa-exclamation-triangle'
        )->cle($cle));

        $this->envoyerAuxParents($eleve, 'assiduite.seuil', 'assiduite',
            "Seuil d'absences atteint",
            "Cumule {$totalAffiche} h d'absence cette année (seuil : {$seuil} h). Merci de prendre contact avec l'établissement.",
            'enfant', 'danger', 'fa-exclamation-triangle', $cle, '#assiduite');

        $this->envoyer($this->dest->parRole(['surveillant', 'directeur'], $this->dest->cycleDeClasse($classe)), A::make(
            'assiduite.seuil_direction', 'assiduite',
            "Seuil d'absences dépassé",
            "{$eleve->nom} {$eleve->prenom}" . ($classe ? " ({$classe->nom})" : '') . " cumule {$totalAffiche} h d'absence cette année.",
            $classe ? route('assiduite.index', ['eleve' => $eleve, 'classe' => $classe]) : null,
            'danger',
            'fa-exclamation-triangle'
        )->cle($cle));
    }

    /**
     * Comptables et secrétaires des cycles où intervient le professeur.
     */
    private function validateursPointage(Professeur $professeur): array
    {
        $cycleIds = $professeur->getCycleIds();

        if (!$cycleIds) {
            return [$this->dest->parRole(['comptable', 'secretaire'])];
        }

        return array_map(fn ($cycleId) => $this->dest->parRole(['comptable', 'secretaire'], $cycleId), $cycleIds);
    }

    /**
     * Motif saisi pour une absence ou un retard (" — motif : …"), vide sans justification réelle.
     */
    private function motif(?string $justification): string
    {
        $justification = trim((string) $justification);

        if ($justification === '' || strcasecmp($justification, 'Absence de justification') === 0) {
            return ' (non justifié)';
        }

        return " — motif : {$justification}";
    }
}
