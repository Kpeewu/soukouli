<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\AnneeScolaire;
use App\Models\ConfigurationFrais;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Paiement;
use App\Models\Recu;
use App\Models\TranchePaiement;
use App\Notifications\AlerteNotification as A;
use Illuminate\Support\Collection;

/**
 * Catalogue D : frais scolaires.
 */
class FraisNotifier extends Notifier
{
    /** D1 : paiement enregistré, reçu disponible. */
    public function paiement(Paiement $paiement): void
    {
        $this->proteger(function () use ($paiement) {
            $paiement->loadMissing('eleve', 'recu', 'tranche');
            if (!$paiement->eleve) {
                return;
            }

            $tranche = $paiement->tranche ? " ({$paiement->tranche->nom})" : '';
            $recu = $paiement->recu ? " Reçu N° {$paiement->recu->numero}." : '';

            $this->envoyer($this->dest->eleve($paiement->eleve), A::make(
                'frais.paiement', 'frais',
                'Paiement enregistré',
                "Paiement de {$this->montant($paiement->montant)} reçu pour {$paiement->motif}{$tranche}.{$recu}",
                route('espace-eleve.index'),
                'success',
                'fa-receipt'
            ));

            $this->envoyerAuxParents($paiement->eleve, 'frais.paiement', 'frais',
                'Paiement enregistré',
                "Paiement de {$this->montant($paiement->montant)} reçu pour {$paiement->motif}{$tranche}.{$recu}",
                'enfant', 'success', 'fa-receipt', null, '#paiements');

            $this->bulletinsDebloques($paiement);
        });
    }

    /**
     * D7 : le paiement solde les frais de l'année, ce qui débloque la consultation des bulletins.
     */
    private function bulletinsDebloques(Paiement $paiement): void
    {
        $eleve = $paiement->eleve;
        if (!$eleve->getClasseActuelle()) {
            return;
        }

        $solde = $eleve->getSoldeRestant();
        if ($solde > 0 || $solde + (float) $paiement->montant <= 0) {
            return;
        }

        $cle = "bulletins:{$eleve->id}:" . ($paiement->annee_scolaire_id ?? AnneeScolaire::getAnneeScolaireActive()?->id);

        $this->envoyer($this->dest->eleve($eleve), A::make(
            'frais.bulletins_disponibles', 'frais',
            'Bulletins disponibles',
            'Vos frais de scolarité sont entièrement réglés : vos bulletins sont désormais consultables.',
            route('espace-eleve.index') . '#mes-bulletins',
            'success',
            'fa-file-pdf'
        )->cle($cle), false);

        $this->envoyerAuxParents($eleve, 'frais.bulletins_disponibles', 'frais',
            'Bulletins disponibles',
            'Les frais de scolarité sont entièrement réglés : les bulletins sont désormais consultables.',
            'enfant', 'success', 'fa-file-pdf', $cle, '#mes-bulletins');
    }

    /** D2 : reçu annulé. */
    public function recuAnnule(Recu $recu): void
    {
        $this->proteger(function () use ($recu) {
            $recu->loadMissing('paiement.eleve', 'paiement.configurationFrais.cycle');
            $paiement = $recu->paiement;
            $eleve = $paiement?->eleve;
            if (!$eleve) {
                return;
            }

            $this->envoyer($this->dest->eleve($eleve), A::make(
                'frais.recu_annule', 'frais',
                'Reçu annulé',
                "Le reçu N° {$recu->numero} ({$this->montant($paiement->montant)}, {$paiement->motif}) a été annulé. Rapprochez-vous de la comptabilité.",
                route('espace-eleve.index'),
                'danger',
                'fa-ban'
            ));

            $this->envoyerAuxParents($eleve, 'frais.recu_annule', 'frais',
                'Reçu annulé',
                "Le reçu N° {$recu->numero} ({$this->montant($paiement->montant)}, {$paiement->motif}) a été annulé. Rapprochez-vous de la comptabilité.",
                'enfant', 'danger', 'fa-ban', null, '#paiements');

            $this->envoyer([
                $this->dest->roles(['comptable_general']),
                $this->dest->parRole('directeur', $paiement->configurationFrais?->cycle),
            ], A::make(
                'frais.recu_annule_controle', 'frais',
                'Reçu annulé',
                "Reçu N° {$recu->numero} de {$eleve->nom} {$eleve->prenom} ({$this->montant($paiement->montant)}) annulé par "
                    . (auth()->user()?->nomComplet() ?? 'un comptable') . " : {$recu->motif_annulation}",
                route('comptabilite.eleve.fiche', $eleve),
                'danger',
                'fa-ban'
            ));
        });
    }

    /**
     * D3 : nouvelles tranches ou dates limites modifiées pour une configuration de frais.
     *
     * @param  Collection<TranchePaiement>  $nouvelles
     * @param  Collection<TranchePaiement>  $datesModifiees
     */
    public function echeancier(ConfigurationFrais $config, Collection $nouvelles, Collection $datesModifiees): void
    {
        if ($nouvelles->isEmpty() && $datesModifiees->isEmpty()) {
            return;
        }

        $this->proteger(function () use ($config, $nouvelles, $datesModifiees) {
            $config->loadMissing('typeFrais', 'cycle');
            $annee = AnneeScolaire::find($config->annee_scolaire_id);

            // On ne prévient que pour l'année réellement en cours (ou l'année à venir déjà générée)
            $courante = AnneeScolaire::getAnneeScolaire();
            if (!$annee || !$config->actif || ($courante && $annee->id < $courante->id)) {
                return;
            }

            $type = $config->typeFrais->nom ?? 'Frais';
            $lignes = [];

            foreach ($nouvelles->sortBy('date_limite') as $t) {
                $lignes[] = "{$t->nom} : {$this->montant($t->montant)} avant le {$this->date($t->date_limite)}";
            }
            foreach ($datesModifiees->sortBy('date_limite') as $t) {
                $lignes[] = "{$t->nom} : nouvelle date limite le {$this->date($t->date_limite)}";
            }

            $titre = $datesModifiees->isNotEmpty() && $nouvelles->isEmpty()
                ? "Échéance modifiée — {$type}"
                : "Nouvelle échéance — {$type}";

            $this->envoyer($this->dest->elevesDuCycle($config->cycle_id, $annee, $config->niveau), A::make(
                'frais.echeancier', 'frais',
                $titre,
                implode(' ; ', $lignes) . '.',
                route('espace-eleve.index'),
                'info',
                'fa-calendar-day'
            ));
        });
    }

    /** D4 : rappel d'échéance à J-7 / J-1 (cron). */
    public function rappelEcheance(TranchePaiement $tranche, Eleve $eleve, float $reste, int $jours): int
    {
        $total = 0;

        $this->proteger(function () use ($tranche, $eleve, $reste, $jours, &$total) {
            $tranche->loadMissing('configurationFrais.typeFrais');
            $type = $tranche->configurationFrais->typeFrais->nom ?? 'Frais';
            $quand = $jours <= 1 ? 'demain' : "dans {$jours} jours";

            $total = $this->envoyer($this->dest->eleve($eleve), A::make(
                'frais.rappel_echeance', 'frais',
                "Échéance {$quand}",
                "{$type} — {$tranche->nom} : il reste {$this->montant($reste)} à régler avant le {$this->date($tranche->date_limite)}.",
                route('espace-eleve.index'),
                'warning',
                'fa-bell'
            )->cle("rappel-tranche:{$tranche->id}:{$eleve->id}:J-{$jours}"), false);

            $total += $this->envoyerAuxParents($eleve, 'frais.rappel_echeance', 'frais',
                "Échéance {$quand}",
                "{$type} — {$tranche->nom} : il reste {$this->montant($reste)} à régler avant le {$this->date($tranche->date_limite)}.",
                'enfant', 'warning', 'fa-bell', "rappel-tranche:{$tranche->id}:{$eleve->id}:J-{$jours}");
        });

        return $total;
    }

    /**
     * D5 : paiement en retard (cron). Rappel le lendemain de l'échéance, puis une fois par semaine.
     */
    public function retard(TranchePaiement $tranche, Eleve $eleve, float $reste): int
    {
        $total = 0;

        $this->proteger(function () use ($tranche, $eleve, $reste, &$total) {
            $tranche->loadMissing('configurationFrais.typeFrais');
            $type = $tranche->configurationFrais->typeFrais->nom ?? 'Frais';

            $total = $this->envoyer($this->dest->eleve($eleve), A::make(
                'frais.retard', 'frais',
                'Paiement en retard',
                "{$type} — {$tranche->nom} : {$this->montant($reste)} restaient dus au {$this->date($tranche->date_limite)}. Merci de régulariser auprès de la comptabilité.",
                route('espace-eleve.index'),
                'danger',
                'fa-exclamation-circle'
            )->cle("retard-tranche:{$tranche->id}:{$eleve->id}:" . now()->format('o-W')), false);

            $total += $this->envoyerAuxParents($eleve, 'frais.retard', 'frais',
                'Paiement en retard',
                "{$type} — {$tranche->nom} : {$this->montant($reste)} restaient dus au {$this->date($tranche->date_limite)}. Merci de régulariser auprès de la comptabilité.",
                'enfant', 'danger', 'fa-exclamation-circle', "retard-tranche:{$tranche->id}:{$eleve->id}:" . now()->format('o-W'));
        });

        return $total;
    }

    /** D6 : récapitulatif hebdomadaire des retards (cron, le lundi). */
    public function recapRetards(?Cycle $cycle, int $nombre, float $montant): int
    {
        if ($nombre === 0) {
            return 0;
        }

        $total = 0;

        $this->proteger(function () use ($cycle, $nombre, $montant, &$total) {
            $destinataires = $cycle
                ? $this->dest->roles(['comptable_' . strtolower($cycle->code), 'directeur_' . strtolower($cycle->code)])
                : $this->dest->roles(['comptable_general', 'directeur_general']);

            $total = $this->envoyer($destinataires, A::make(
                'frais.recap_retards', 'frais',
                'Récapitulatif des retards de paiement',
                ($cycle ? "Cycle {$cycle->nom} : " : 'Tous cycles : ') . "{$nombre} élève(s) en retard, {$this->montant($montant)} restant à recouvrer.",
                route('comptabilite.retard'),
                'warning',
                'fa-chart-line'
            )->cle('recap-retards:' . ($cycle?->id ?? 'global') . ':' . now()->format('o-W')), false);
        });

        return $total;
    }
}
