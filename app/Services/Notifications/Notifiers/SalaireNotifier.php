<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\AttestationEmploi;
use App\Models\PaiementSalaire;
use App\Models\Professeur;
use App\Models\User;
use App\Notifications\AlerteNotification as A;
use Illuminate\Support\Carbon;

/**
 * Catalogue E : salaires et ressources humaines.
 */
class SalaireNotifier extends Notifier
{
    /** E1 : paiement (acompte ou solde) du salaire d'un mois. */
    public function paiement(PaiementSalaire $paiement, bool $solde): void
    {
        $this->proteger(function () use ($paiement, $solde) {
            $mois = Carbon::parse($paiement->mois)->translatedFormat('F Y');

            $this->envoyer($this->beneficiaire($paiement), A::make(
                'salaire.paiement', 'salaires',
                $solde ? 'Salaire payé' : 'Acompte sur salaire',
                ($solde ? 'Votre salaire de ' : 'Un acompte sur votre salaire de ') . "{$mois} a été réglé : {$this->montant($paiement->montant)} (le {$this->date($paiement->date_paiement)}).",
                null,
                'success',
                'fa-wallet'
            ));
        });
    }

    /** E2 : paiement de salaire annulé. */
    public function paiementAnnule(PaiementSalaire $paiement): void
    {
        $this->proteger(function () use ($paiement) {
            $mois = Carbon::parse($paiement->mois)->translatedFormat('F Y');

            $this->envoyer($this->beneficiaire($paiement), A::make(
                'salaire.paiement_annule', 'salaires',
                'Paiement de salaire annulé',
                "Le paiement de {$this->montant($paiement->montant)} sur votre salaire de {$mois} a été annulé par la comptabilité.",
                null,
                'danger',
                'fa-wallet'
            ));
        });
    }

    /** E3 : rémunération modifiée. */
    public function remunerationModifiee(Professeur|User $employe, $ancienMontant, $nouveauMontant, ?string $nouveauType = null): void
    {
        $this->proteger(function () use ($employe, $ancienMontant, $nouveauMontant, $nouveauType) {
            $userId = $employe instanceof Professeur ? $employe->user_id : $employe->id;
            $type = $nouveauType ? ($nouveauType === Professeur::TYPE_VACATAIRE ? ' (vacataire, taux horaire)' : ' (permanent)') : '';
            $montant = $nouveauMontant !== null && $nouveauMontant !== '' ? $this->montant($nouveauMontant) : 'non renseigné';

            $this->envoyer($userId, A::make(
                'salaire.modifie', 'salaires',
                'Rémunération mise à jour',
                "Votre rémunération a été modifiée{$type} : {$montant}"
                    . ($ancienMontant !== null ? " (auparavant {$this->montant($ancienMontant)})." : '.'),
                null,
                'info',
                'fa-wallet'
            ));
        });
    }

    /**
     * E4 : attestation d'emploi générée par un membre du personnel (il la génère lui-même) :
     * la direction et le secrétariat général en sont informés pour la traçabilité.
     */
    public function attestationGeneree(AttestationEmploi $attestation, User $employe): void
    {
        $this->proteger(function () use ($attestation, $employe) {
            $this->envoyer($this->dest->roles(['directeur_general', 'secretaire_general']), A::make(
                'salaire.attestation', 'salaires',
                "Attestation d'emploi délivrée",
                "{$employe->nomComplet()} a généré l'attestation d'emploi N° {$attestation->numero}.",
                null,
                'info',
                'fa-file-signature'
            ));
        });
    }

    /** E5 : salaires du mois précédent non (entièrement) payés (cron, à partir du 5). */
    public function rappelSalairesImpayes(int $nombre, Carbon $mois): int
    {
        if ($nombre === 0) {
            return 0;
        }

        $total = 0;

        $this->proteger(function () use ($nombre, $mois, &$total) {
            $total = $this->envoyer($this->dest->parRole('comptable'), A::make(
                'salaire.rappel', 'salaires',
                'Salaires à régler',
                "{$nombre} employé(s) n'ont reçu aucun paiement pour " . $mois->translatedFormat('F Y') . '.',
                route('salaires.index'),
                'warning',
                'fa-exclamation-triangle'
            )->cle('rappel-salaires:' . $mois->format('Y-m')), false);
        });

        return $total;
    }

    private function beneficiaire(PaiementSalaire $paiement): ?int
    {
        if ($paiement->professeur_id) {
            return Professeur::find($paiement->professeur_id)?->user_id;
        }

        return $paiement->user_id;
    }
}
