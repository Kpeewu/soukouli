<?php

namespace Database\Seeders;

use App\Models\CotisationSociale;
use App\Models\RegimeFiscal;
use App\Models\Setting;
use App\Models\TrancheImpot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegimeFiscalSeeder extends Seeder
{
    /**
     * Non destructif : ne cree que les regimes, tranches et cotisations absents, pour
     * ne jamais ecraser les ajustements d'un administrateur lors d'un redeploiement.
     */
    public function run(): void
    {
        $this->appliquer(ecraser: false);

        $this->command?->info('Régimes fiscaux (Togo/Bénin/Mali/Burkina Faso) initialisés.');
    }

    /**
     * Applique les valeurs de reference. Avec $ecraser, remplace les parametres, les
     * tranches et les cotisations des regimes existants, sans toucher au regime actif.
     */
    public function appliquer(bool $ecraser): void
    {
        DB::transaction(function () use ($ecraser) {
            foreach ($this->valeursDeReference() as $data) {
                $parametres = array_merge($data['parametres'], [
                    'nom_impot' => $data['nom_impot'],
                    'nom_affichage' => $data['nom_affichage'],
                    'notes' => $data['notes'],
                ]);

                $regime = RegimeFiscal::where('pays', $data['pays'])->first();

                if (!$regime) {
                    $regime = RegimeFiscal::create($parametres + ['pays' => $data['pays'], 'actif' => $data['actif']]);
                } elseif ($ecraser) {
                    $regime->update($parametres);
                    $regime->tranches()->delete();
                    $regime->cotisations()->delete();
                }

                if ($regime->tranches()->doesntExist()) {
                    foreach ($data['tranches'] as $index => [$seuilMin, $seuilMax, $taux]) {
                        TrancheImpot::create([
                            'regime_fiscal_id' => $regime->id,
                            'numero' => $index + 1,
                            'seuil_min' => $seuilMin,
                            'seuil_max' => $seuilMax,
                            'taux' => $taux,
                        ]);
                    }
                }

                if ($regime->cotisations()->doesntExist()) {
                    foreach ($data['cotisations'] as $index => $cotisation) {
                        [$nom, $tauxSalarial, $tauxPatronal, $plafond, $deductible] = $cotisation;
                        CotisationSociale::create([
                            'regime_fiscal_id' => $regime->id,
                            'nom' => $nom,
                            'taux_salarial' => $tauxSalarial,
                            'taux_patronal' => $tauxPatronal,
                            'plafond_mensuel' => $plafond,
                            'deductible_impot' => $deductible,
                            'assiette' => $cotisation[5] ?? CotisationSociale::ASSIETTE_BRUT,
                            'ordre' => $index + 1,
                        ]);
                    }
                }
            }

            // Interrupteur global d'application : initialise a "actif" seulement s'il
            // n'existe pas encore, pour ne jamais ecraser le choix d'un administrateur.
            if (Setting::get('regime_fiscal_applique') === null) {
                Setting::set('regime_fiscal_applique', true, 'boolean', 'fiscal');
            }
        });
    }

    /**
     * Bareme de reference (decembre 2026), reproduisant les bulletins types fournis
     * pour un brut de 300 000 FCFA. A revoir a chaque loi de finances.
     * Cotisations : [nom, taux salarial, taux patronal, plafond mensuel, deductible, assiette].
     */
    private function valeursDeReference(): array
    {
        $aVerifier = ' La répartition des charges patronales par ligne est déduite du total du bulletin de référence : à vérifier.';

        return [
            [
                'pays' => 'TOGO',
                'nom_impot' => 'IRPP',
                'nom_affichage' => 'Togo — IRPP',
                'actif' => true,
                'notes' => "Barème de référence (décembre 2026), barème annuel. Base : brut − CNSS retraite − AMU salariale − abattement 28 % (plafonné à 2 800 000/an) − 10 000 FCFA/mois par personne à charge (6 au plus), arrondie au millier inférieur. À revoir à chaque loi de finances." . $aVerifier,
                'parametres' => [
                    'periodicite_bareme' => RegimeFiscal::PERIODICITE_ANNUEL,
                    'taux_abattement_forfaitaire' => 28,
                    'plafond_abattement_forfaitaire' => 2800000,
                    'abattement_apres_cotisations' => true,
                    'arrondi_base_imposable' => 1000,
                    'arrondi_impot_pas' => 1,
                    'arrondi_impot_mode' => RegimeFiscal::ARRONDI_PLUS_PROCHE,
                    'reduction_impot_taux_revenu' => null,
                    'deduction_par_personne_a_charge' => 10000,
                    'max_personnes_a_charge' => 6,
                    'reduction_impot_taux_marie' => null,
                    'reductions_charges_famille' => null,
                    'conjoint_a_charge' => false,
                ],
                'tranches' => [
                    [0, 900000, 0],
                    [900000, 3000000, 3],
                    [3000000, 6000000, 10],
                    [6000000, 9000000, 15],
                    [9000000, 12000000, 20],
                    [12000000, 15000000, 25],
                    [15000000, 20000000, 30],
                    [20000000, null, 35],
                ],
                'cotisations' => [
                    ['CNSS Pensions', 4, 8.5, null, true],
                    ['CNSS Prestations familiales et maternité', 0, 7, null, false],
                    ['CNSS Risques professionnels', 0, 2, null, false],
                    ['Assurance maladie universelle (AMU)', 5, 5, null, true],
                ],
            ],
            [
                'pays' => 'BENIN',
                'nom_impot' => 'ITS',
                'nom_affichage' => 'Bénin — ITS',
                'actif' => false,
                'notes' => "Barème de référence (décembre 2026), barème mensuel. Base : brut imposable arrondi au millier inférieur, sans abattement ni charge de famille, CNSS salariale non déduite. Impôt arrondi à la dizaine. VPS : 4 % (taux réduit possible pour l'enseignement privé). À revoir à chaque loi de finances." . $aVerifier,
                'parametres' => [
                    'periodicite_bareme' => RegimeFiscal::PERIODICITE_MENSUEL,
                    'taux_abattement_forfaitaire' => null,
                    'plafond_abattement_forfaitaire' => null,
                    'abattement_apres_cotisations' => false,
                    'arrondi_base_imposable' => 1000,
                    'arrondi_impot_pas' => 10,
                    'arrondi_impot_mode' => RegimeFiscal::ARRONDI_INFERIEUR,
                    'reduction_impot_taux_revenu' => null,
                    'deduction_par_personne_a_charge' => null,
                    'max_personnes_a_charge' => null,
                    'reduction_impot_taux_marie' => null,
                    'reductions_charges_famille' => null,
                    'conjoint_a_charge' => false,
                ],
                'tranches' => [
                    [0, 60000, 0],
                    [60000, 150000, 10],
                    [150000, 250000, 15],
                    [250000, 500000, 19],
                    [500000, null, 30],
                ],
                'cotisations' => [
                    ['CNSS Pensions', 3.6, 6.4, null, false],
                    ['CNSS Prestations familiales', 0, 9, null, false],
                    ['CNSS Risques professionnels', 0, 1, null, false],
                    ['Versement patronal sur salaires (VPS)', 0, 4, null, false],
                ],
            ],
            [
                'pays' => 'MALI',
                'nom_impot' => 'ITS',
                'nom_affichage' => 'Mali — ITS',
                'actif' => false,
                'notes' => "Barème de référence (décembre 2026), barème annuel. Base : brut − INPS pension (AMO non déductible), annualisée et arrondie au millier inférieur, sans abattement. Réduction pour charges de famille (10 % marié, 2,5 % par enfant jusqu'au 10e) puis réduction de 2 % du revenu imposable. À revoir à chaque loi de finances." . $aVerifier,
                'parametres' => [
                    'periodicite_bareme' => RegimeFiscal::PERIODICITE_ANNUEL,
                    'taux_abattement_forfaitaire' => null,
                    'plafond_abattement_forfaitaire' => null,
                    'abattement_apres_cotisations' => false,
                    'arrondi_base_imposable' => 1000,
                    'arrondi_impot_pas' => 1,
                    'arrondi_impot_mode' => RegimeFiscal::ARRONDI_PLUS_PROCHE,
                    'reduction_impot_taux_revenu' => 2,
                    'deduction_par_personne_a_charge' => null,
                    'max_personnes_a_charge' => null,
                    'reduction_impot_taux_marie' => 10,
                    'reductions_charges_famille' => array_map(
                        fn ($n) => ['personnes' => $n, 'taux' => $n * 2.5],
                        range(1, 10)
                    ),
                    'conjoint_a_charge' => false,
                ],
                'tranches' => [
                    [0, 330000, 0],
                    [330000, 578400, 5],
                    [578400, 1176400, 12],
                    [1176400, 1789733, 18],
                    [1789733, 2384195, 26],
                    [2384195, 3494130, 31],
                    [3494130, null, 37],
                ],
                'cotisations' => [
                    ['INPS pensions', 3.6, 5.4, null, true],
                    ['AMO — assurance maladie obligatoire', 3.06, 3.5, null, false],
                    ['INPS prestations familiales', 0, 8, null, false],
                    ['INPS accidents du travail', 0, 1, null, false],
                    ['Contribution ANPE', 0, 1, null, false],
                    ['CFE — contribution forfaitaire employeur', 0, 3.5, null, false],
                    ['Taxe logement', 0, 1, null, false],
                ],
            ],
            [
                'pays' => 'BURKINA_FASO',
                'nom_impot' => 'IUTS',
                'nom_affichage' => 'Burkina Faso — IUTS',
                'actif' => false,
                'notes' => "Barème de référence (décembre 2026), barème mensuel (CGI art. 105 à 113). Base : brut − cotisation retraite − abattement 25 % du salaire de base (20 % pour les catégories supérieures), arrondie à la centaine inférieure. Réduction pour charges de famille : 8 % à 14 % (4 charges au plus). Fonds de soutien patriotique : 1 % du net. À revoir à chaque loi de finances." . $aVerifier,
                'parametres' => [
                    'periodicite_bareme' => RegimeFiscal::PERIODICITE_MENSUEL,
                    'taux_abattement_forfaitaire' => 25,
                    'plafond_abattement_forfaitaire' => null,
                    'abattement_apres_cotisations' => false,
                    'arrondi_base_imposable' => 100,
                    'arrondi_impot_pas' => 1,
                    'arrondi_impot_mode' => RegimeFiscal::ARRONDI_INFERIEUR,
                    'reduction_impot_taux_revenu' => null,
                    'deduction_par_personne_a_charge' => null,
                    'max_personnes_a_charge' => null,
                    'reduction_impot_taux_marie' => null,
                    'reductions_charges_famille' => [
                        ['personnes' => 1, 'taux' => 8],
                        ['personnes' => 2, 'taux' => 10],
                        ['personnes' => 3, 'taux' => 12],
                        ['personnes' => 4, 'taux' => 14],
                    ],
                    'conjoint_a_charge' => false,
                ],
                'tranches' => [
                    [0, 30000, 0],
                    [30000, 50000, 12.1],
                    [50000, 80000, 13.9],
                    [80000, 120000, 15.7],
                    [120000, 170000, 18.4],
                    [170000, 250000, 21.7],
                    [250000, null, 25],
                ],
                'cotisations' => [
                    ['CNSS Vieillesse', 5.5, 5.5, 800000, true],
                    ['CNSS Prestations familiales et maternité', 0, 7, 800000, false],
                    ['CNSS Risques professionnels', 0, 3.5, 800000, false],
                    ["Taxe patronale et d'apprentissage", 0, 3, null, false],
                    ['Fonds de soutien patriotique', 1, 0, null, false, CotisationSociale::ASSIETTE_NET_APRES_IMPOT],
                ],
            ],
        ];
    }
}
