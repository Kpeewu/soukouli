<?php

namespace App\Services;

use App\Models\CotisationSociale;
use App\Models\Professeur;
use App\Models\RegimeFiscal;
use App\Models\Setting;
use App\Models\User;

class TaxeSalaireService
{
    private ?RegimeFiscal $regimeActifCache = null;

    private bool $regimeCharge = false;

    /**
     * Calcule le detail complet de la paie (cotisations, impot, net) pour un salaire
     * brut mensuel donne, selon le regime fiscal fourni ou, a defaut, le regime actif.
     * Si aucun regime n'est applicable (aucun actif, ou application desactivee),
     * retourne un resultat neutre (net = brut) pour ne jamais bloquer le calcul.
     *
     * Les montants de la periode du bareme (mensuel ou annuel) sont ramenes au mois
     * dans le resultat.
     */
    public function calculer(float $brut, ?RegimeFiscal $regime = null, int $personnesACharge = 0, bool $marie = false): array
    {
        $regime ??= $this->regimeActif();

        if (!$regime) {
            return [
                'brut' => $brut,
                'regime' => null,
                'cotisations' => [],
                'total_cotisations_salariales' => 0.0,
                'total_cotisations_patronales' => 0.0,
                'abattement' => 0.0,
                'deduction_charges_famille' => 0.0,
                'base_imposable' => $brut,
                'impot_avant_reductions' => 0.0,
                'reductions_impot' => 0.0,
                'impot' => 0.0,
                'net' => $brut,
                'cout_total_employeur' => $brut,
            ];
        }

        $periode = $regime->estAnnuel() ? 12 : 1;

        $cotisations = [];
        $totalSalarialBrut = 0.0;
        $deductibles = 0.0;
        foreach ($regime->cotisations as $cotisation) {
            if ($cotisation->assiette === CotisationSociale::ASSIETTE_NET_APRES_IMPOT) {
                continue;
            }
            $ligne = $this->ligneCotisation($cotisation, $brut);
            $cotisations[] = $ligne;
            $totalSalarialBrut += $ligne['part_salariale'];
            if ($cotisation->deductible_impot) {
                $deductibles += $ligne['part_salariale'];
            }
        }

        $apresCotisations = $brut - $deductibles;

        $abattement = 0.0;
        if ($regime->taux_abattement_forfaitaire !== null) {
            $baseAbattement = $regime->abattement_apres_cotisations ? $apresCotisations : $brut;
            $abattement = $baseAbattement * $periode * (float) $regime->taux_abattement_forfaitaire / 100;
            if ($regime->plafond_abattement_forfaitaire !== null) {
                $abattement = min($abattement, (float) $regime->plafond_abattement_forfaitaire);
            }
        }

        $nbCharges = $personnesACharge + ($regime->conjoint_a_charge && $marie ? 1 : 0);

        $deductionFamille = 0.0;
        if ($regime->deduction_par_personne_a_charge !== null) {
            $nbDeduits = $regime->max_personnes_a_charge !== null
                ? min($nbCharges, $regime->max_personnes_a_charge)
                : $nbCharges;
            $deductionFamille = (float) $regime->deduction_par_personne_a_charge * $nbDeduits * $periode;
        }

        $baseImposable = max(0, $apresCotisations * $periode - $abattement - $deductionFamille);
        if ($regime->arrondi_base_imposable) {
            $baseImposable = self::plancher($baseImposable / $regime->arrondi_base_imposable) * $regime->arrondi_base_imposable;
        }

        $impotAvantReductions = $this->calculerImpot($baseImposable, $regime);

        $tauxReduction = min(100, ($marie ? (float) $regime->reduction_impot_taux_marie : 0)
            + $this->tauxReductionCharges($regime, $nbCharges));
        $impotPeriode = $impotAvantReductions * (1 - $tauxReduction / 100);

        if ($regime->reduction_impot_taux_revenu !== null) {
            $impotPeriode -= $baseImposable * (float) $regime->reduction_impot_taux_revenu / 100;
        }
        $impotPeriode = max(0, $impotPeriode);

        $impot = $this->arrondirImpot($impotPeriode / $periode, $regime);

        $netAvantContributions = $brut - $totalSalarialBrut - $impot;
        foreach ($regime->cotisations as $cotisation) {
            if ($cotisation->assiette === CotisationSociale::ASSIETTE_NET_APRES_IMPOT) {
                $cotisations[] = $this->ligneCotisation($cotisation, max(0, $netAvantContributions));
            }
        }

        $totalSalarial = array_sum(array_column($cotisations, 'part_salariale'));
        $totalPatronal = array_sum(array_column($cotisations, 'part_patronale'));

        return [
            'brut' => $brut,
            'regime' => $regime,
            'cotisations' => $cotisations,
            'total_cotisations_salariales' => $totalSalarial,
            'total_cotisations_patronales' => $totalPatronal,
            'abattement' => $abattement / $periode,
            'deduction_charges_famille' => $deductionFamille / $periode,
            'base_imposable' => $baseImposable / $periode,
            'impot_avant_reductions' => $impotAvantReductions / $periode,
            'reductions_impot' => max(0, ($impotAvantReductions - $impotPeriode) / $periode),
            'impot' => $impot,
            'net' => max(0, $brut - $totalSalarial - $impot),
            'cout_total_employeur' => $brut + $totalPatronal,
        ];
    }

    /**
     * Detail de paie d'un employe : brut (montant_salaire, ou un brut historique
     * fourni) et charges de famille lues sur sa fiche.
     */
    public function calculerPour(Professeur|User $payee, ?float $brut = null): array
    {
        return $this->calculer(
            $brut ?? (float) ($payee->montant_salaire ?? 0),
            null,
            (int) ($payee->personnes_a_charge ?? 0),
            (bool) ($payee->marie ?? false),
        );
    }

    /**
     * Net a payer d'un employe, utilise par SalaireService comme "montant prevu" des
     * enseignants permanents et du personnel.
     */
    public function netPour(Professeur|User $payee, ?float $brut = null): float
    {
        return $this->calculerPour($payee, $brut)['net'];
    }

    private function ligneCotisation(CotisationSociale $cotisation, float $montant): array
    {
        $plafond = $cotisation->plafond_mensuel !== null ? (float) $cotisation->plafond_mensuel : null;
        $assiette = $plafond !== null ? min($montant, $plafond) : $montant;

        return [
            'nom' => $cotisation->nom,
            'assiette' => $assiette,
            'part_salariale' => self::plancher($assiette * (float) $cotisation->taux_salarial / 100),
            'part_patronale' => self::plancher($assiette * (float) $cotisation->taux_patronal / 100),
            'deductible_impot' => $cotisation->deductible_impot,
            'apres_impot' => $cotisation->assiette === CotisationSociale::ASSIETTE_NET_APRES_IMPOT,
        ];
    }

    /**
     * Applique le bareme progressif tranche par tranche (jamais le taux marginal sur
     * la totalite de la base imposable).
     */
    private function calculerImpot(float $baseImposable, RegimeFiscal $regime): float
    {
        $impot = 0.0;

        foreach ($regime->tranches as $tranche) {
            $seuilMin = (float) $tranche->seuil_min;

            if ($baseImposable <= $seuilMin) {
                continue;
            }

            $seuilMax = $tranche->seuil_max !== null ? (float) $tranche->seuil_max : INF;
            $montantDansTranche = min($baseImposable, $seuilMax) - $seuilMin;

            if ($montantDansTranche > 0) {
                $impot += $montantDansTranche * (float) $tranche->taux / 100;
            }
        }

        return $impot;
    }

    /**
     * Taux de reduction d'impot pour le nombre de personnes a charge : la ligne du
     * tableau la plus elevee qui ne depasse pas ce nombre (la derniere ligne s'applique
     * au-dela).
     */
    private function tauxReductionCharges(RegimeFiscal $regime, int $nbCharges): float
    {
        $taux = 0.0;
        foreach ($regime->reductions_charges_famille ?? [] as $ligne) {
            if ((int) $ligne['personnes'] <= $nbCharges) {
                $taux = max($taux, (float) $ligne['taux']);
            }
        }

        return $taux;
    }

    private function arrondirImpot(float $impot, RegimeFiscal $regime): float
    {
        $pas = max(1, (int) $regime->arrondi_impot_pas);
        $quotient = $impot / $pas;

        $arrondi = $regime->arrondi_impot_mode === RegimeFiscal::ARRONDI_INFERIEUR
            ? self::plancher($quotient)
            : round($quotient);

        return $arrondi * $pas;
    }

    /**
     * Arrondi a l'inferieur tolerant aux imprecisions flottantes (ex: 300000 x 3,06 %
     * peut donner 9179,9999... au lieu de 9180).
     */
    private static function plancher(float $valeur): float
    {
        return floor($valeur + 1e-6);
    }

    private function regimeActif(): ?RegimeFiscal
    {
        if (!$this->regimeCharge) {
            $applique = filter_var(Setting::get('regime_fiscal_applique', true), FILTER_VALIDATE_BOOLEAN);
            $this->regimeActifCache = $applique ? RegimeFiscal::actifOuNull() : null;
            $this->regimeCharge = true;
        }

        return $this->regimeActifCache;
    }
}
