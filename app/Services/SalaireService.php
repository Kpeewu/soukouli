<?php

namespace App\Services;

use App\Models\HistoriqueSalaire;
use App\Models\PaiementSalaire;
use App\Models\Professeur;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SalaireService
{
    public function __construct(
        private PointageService $pointageService,
        private TaxeSalaireService $taxeSalaireService,
    ) {
    }

    /**
     * Resume le statut d'un mois a partir de ses paiements actifs : le montant prevu retenu
     * est celui historise sur le dernier paiement du mois (le taux en vigueur au moment ou il
     * a ete verse), sinon le taux actuel de l'employe (mois pas encore paye).
     */
    public function resumeMois($paiements, float $montantPrevuActuel): array
    {
        $totalPaye = (float) $paiements->sum('montant');
        $prevu = $paiements->isNotEmpty()
            ? (float) $paiements->last()->montant_prevu
            : $montantPrevuActuel;

        $reste = max($prevu - $totalPaye, 0);

        if ($prevu <= 0) {
            $statut = 'indetermine';
        } elseif ($totalPaye <= 0) {
            $statut = 'non_paye';
        } elseif ($totalPaye >= $prevu) {
            $statut = 'paye';
        } else {
            $statut = 'acompte';
        }

        return [
            'montant_prevu' => $prevu,
            'total_paye' => $totalPaye,
            'reste' => $reste,
            'statut' => $statut,
        ];
    }

    /**
     * Pour un enseignant permanent ou un membre du personnel, montant_salaire est le
     * salaire BRUT : le "montant prevu" retourne ici est le NET calcule via le regime
     * fiscal actif (TaxeSalaireService). Inchange pour un vacataire (paye a l'heure,
     * aucune notion de regime fiscal applicable).
     */
    public function montantPrevuActuel(Professeur|User $payee): float
    {
        if ($payee instanceof Professeur) {
            if ($payee->type === Professeur::TYPE_VACATAIRE) {
                $montantPointage = $this->pointageService->montantPrevuParPointage($payee, now()->startOfMonth());
                if ($montantPointage !== null) {
                    return $montantPointage;
                }
                return 0;
            }
            return $this->taxeSalaireService->netPour($payee);
        }

        return $this->taxeSalaireService->netPour($payee);
    }

    /**
     * Determine le montant prevu pour un mois donne en se basant sur l'historique des
     * changements de salaire : utile pour un mois sans paiement encore enregistre, dont le
     * "prevu" ne doit pas forcement etre le taux actuel si le salaire a change depuis. Un mois
     * deja paye garde son propre montant_prevu historise sur le paiement (voir resumeMois) et
     * n'utilise donc jamais cette methode.
     */
    public function montantPrevuPourMois(Professeur|User $payee, Collection $historique, Carbon $moisDate): float
    {
        if ($payee instanceof Professeur && $payee->type === Professeur::TYPE_VACATAIRE) {
            return $this->pointageService->montantPrevuParPointage($payee, $moisDate) ?? 0;
        }

        $finDuMois = $moisDate->copy()->endOfMonth();

        $dernierChangementApplicable = $historique->last(fn ($h) => $h->created_at->lte($finDuMois));

        if ($dernierChangementApplicable) {
            $montantBrut = (float) ($dernierChangementApplicable->nouveau_montant ?? 0);
        } elseif ($historique->isNotEmpty()) {
            $montantBrut = (float) ($historique->first()->ancien_montant ?? 0);
        } else {
            return $this->montantPrevuActuel($payee);
        }

        return $this->taxeSalaireService->netPour($payee, $montantBrut);
    }

    /**
     * Resume de la configuration des salaires (effectifs, repartition, employes sans salaire
     * renseigne) : n'utilise aucune donnee de paiement, utilisable par un role qui n'a pas le
     * droit de voir l'echeancier (ex: secretaire).
     */
    public function bilanConfiguration(Collection $professeurs, Collection $staff): array
    {
        $nbPermanents = $professeurs->filter(fn ($p) => $p->type !== Professeur::TYPE_VACATAIRE)->count();

        return [
            'nb_professeurs' => $professeurs->count(),
            'nb_professeurs_permanents' => $nbPermanents,
            'nb_professeurs_vacataires' => $professeurs->count() - $nbPermanents,
            'nb_staff' => $staff->count(),
            'nb_sans_salaire_configure' => $professeurs->filter(fn ($p) => $this->montantPrevuActuel($p) <= 0)->count()
                + $staff->filter(fn ($u) => $this->montantPrevuActuel($u) <= 0)->count(),
        ];
    }

    /**
     * Bilan des paiements de salaire du mois courant pour un ensemble de professeurs/staff
     * deja filtres par cycle/acces par l'appelant.
     */
    public function bilanMoisCourant(Collection $professeurs, Collection $staff): array
    {
        $moisCourant = now()->startOfMonth();
        $professeurIds = $professeurs->pluck('id');
        $staffIds = $staff->pluck('id');

        $paiements = PaiementSalaire::where('mois', $moisCourant->toDateString())
            ->where(fn ($q) => $q->whereIn('professeur_id', $professeurIds)->orWhereIn('user_id', $staffIds))
            ->get();
        $paiementsParProfesseur = $paiements->whereNotNull('professeur_id')->groupBy('professeur_id');
        $paiementsParUser = $paiements->whereNotNull('user_id')->groupBy('user_id');

        $historiqueParProfesseur = HistoriqueSalaire::whereIn('professeur_id', $professeurIds)
            ->orderBy('created_at')
            ->get()
            ->groupBy('professeur_id');
        $historiqueParUser = HistoriqueSalaire::whereIn('user_id', $staffIds)
            ->orderBy('created_at')
            ->get()
            ->groupBy('user_id');

        $employes = $professeurs
            ->map(fn ($p) => [
                'payee' => $p,
                'historique' => $historiqueParProfesseur->get($p->id, collect()),
                'paiements' => $paiementsParProfesseur->get($p->id, collect()),
            ])
            ->merge($staff->map(fn ($u) => [
                'payee' => $u,
                'historique' => $historiqueParUser->get($u->id, collect()),
                'paiements' => $paiementsParUser->get($u->id, collect()),
            ]));

        $massePrevue = 0;
        $totalPaye = 0;
        $nbPayes = 0;
        $nbAcompte = 0;
        $nbNonPayes = 0;

        foreach ($employes as $e) {
            $prevu = $this->montantPrevuPourMois($e['payee'], $e['historique'], $moisCourant);
            $resume = $this->resumeMois($e['paiements'], $prevu);

            $massePrevue += $resume['montant_prevu'];
            $totalPaye += $resume['total_paye'];

            match ($resume['statut']) {
                'paye' => $nbPayes++,
                'acompte' => $nbAcompte++,
                'non_paye' => $nbNonPayes++,
                default => null,
            };
        }

        return array_merge($this->bilanConfiguration($professeurs, $staff), [
            'masse_salariale_prevue' => $massePrevue,
            'total_paye' => $totalPaye,
            'reste_a_payer' => max($massePrevue - $totalPaye, 0),
            'nb_payes' => $nbPayes,
            'nb_acompte' => $nbAcompte,
            'nb_non_payes' => $nbNonPayes,
        ]);
    }
}
