<?php

namespace App\Http\Controllers;

use App\Models\CotisationSociale;
use App\Models\RegimeFiscal;
use App\Models\Setting;
use App\Models\TrancheImpot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegimeFiscalController extends Controller
{
    public function index()
    {
        $regimes = RegimeFiscal::with(['tranches', 'cotisations'])->orderBy('nom_affichage')->get();
        $regimeFiscalApplique = filter_var(Setting::get('regime_fiscal_applique', true), FILTER_VALIDATE_BOOLEAN);

        return view('comptabilite.admin.configurations-fiscales.index', compact('regimes', 'regimeFiscalApplique'));
    }

    /**
     * Bascule l'interrupteur global d'application du regime fiscal, independamment du
     * regime choisi comme actif : desactive, tous les calculs de salaire des
     * permanents/personnel reviennent au brut (net = brut), sans toucher a la
     * configuration des regimes.
     */
    public function toggleApplication()
    {
        $etatActuel = filter_var(Setting::get('regime_fiscal_applique', true), FILTER_VALIDATE_BOOLEAN);
        $nouvelEtat = !$etatActuel;

        Setting::set('regime_fiscal_applique', $nouvelEtat, 'boolean', 'fiscal');

        return redirect()->route('configurations-fiscales.index')->with('notification', [
            'type' => 'success',
            'message' => $nouvelEtat
                ? 'Application du régime fiscal activée : les salaires nets sont de nouveau calculés avec retenues.'
                : 'Application du régime fiscal désactivée : les montants prévus reviennent au salaire brut.',
        ]);
    }

    public function edit(RegimeFiscal $regime)
    {
        $regime->load(['tranches', 'cotisations']);

        return view('comptabilite.admin.configurations-fiscales.edit', compact('regime'));
    }

    public function update(Request $request, RegimeFiscal $regime)
    {
        $request->validate([
            'nom_impot' => 'required|string|max:50',
            'nom_affichage' => 'required|string|max:100',
            'periodicite_bareme' => 'required|in:' . RegimeFiscal::PERIODICITE_MENSUEL . ',' . RegimeFiscal::PERIODICITE_ANNUEL,
            'taux_abattement_forfaitaire' => 'nullable|numeric|min:0|max:100',
            'plafond_abattement_forfaitaire' => 'nullable|numeric|min:0',
            'arrondi_base_imposable' => 'nullable|integer|min:1',
            'arrondi_impot_pas' => 'nullable|integer|min:1',
            'arrondi_impot_mode' => 'required|in:' . RegimeFiscal::ARRONDI_PLUS_PROCHE . ',' . RegimeFiscal::ARRONDI_INFERIEUR,
            'reduction_impot_taux_revenu' => 'nullable|numeric|min:0|max:100',
            'deduction_par_personne_a_charge' => 'nullable|numeric|min:0',
            'max_personnes_a_charge' => 'nullable|integer|min:1|max:20',
            'reduction_impot_taux_marie' => 'nullable|numeric|min:0|max:100',
            'reductions' => 'nullable|array',
            'reductions.*.personnes' => 'nullable|integer|min:1|max:20|distinct',
            'reductions.*.taux' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'tranches' => 'nullable|array',
            'tranches.*.id' => 'nullable|exists:tranches_impot,id',
            'tranches.*.seuil_min' => 'required_with:tranches|numeric|min:0',
            'tranches.*.seuil_max' => 'nullable|numeric|min:0',
            'tranches.*.taux' => 'required_with:tranches|numeric|min:0|max:100',
            'cotisations' => 'nullable|array',
            'cotisations.*.id' => 'nullable|exists:cotisations_sociales,id',
            'cotisations.*.nom' => 'required_with:cotisations|string|max:100',
            'cotisations.*.taux_salarial' => 'required_with:cotisations|numeric|min:0|max:100',
            'cotisations.*.taux_patronal' => 'required_with:cotisations|numeric|min:0|max:100',
            'cotisations.*.plafond_mensuel' => 'nullable|numeric|min:0',
            'cotisations.*.assiette' => 'nullable|in:' . CotisationSociale::ASSIETTE_BRUT . ',' . CotisationSociale::ASSIETTE_NET_APRES_IMPOT,
            'cotisations.*.deductible_impot' => 'nullable|boolean',
        ]);

        $reductions = collect($request->input('reductions', []))
            ->filter(fn ($r) => ($r['personnes'] ?? '') !== '' && ($r['taux'] ?? '') !== '')
            ->map(fn ($r) => ['personnes' => (int) $r['personnes'], 'taux' => (float) $r['taux']])
            ->sortBy('personnes')
            ->values()
            ->all();

        if ($request->has('tranches') && is_array($request->tranches)) {
            if ($erreur = $this->validerTranches($request->tranches)) {
                return back()->withInput()
                    ->with('notification', ['type' => 'error', 'message' => $erreur]);
            }
        }

        DB::transaction(function () use ($request, $regime, $reductions) {
            $regime->update([
                'nom_impot' => $request->nom_impot,
                'nom_affichage' => $request->nom_affichage,
                'periodicite_bareme' => $request->periodicite_bareme,
                'taux_abattement_forfaitaire' => $request->taux_abattement_forfaitaire ?: null,
                'plafond_abattement_forfaitaire' => $request->plafond_abattement_forfaitaire ?: null,
                'abattement_apres_cotisations' => $request->boolean('abattement_apres_cotisations'),
                'arrondi_base_imposable' => $request->arrondi_base_imposable ?: null,
                'arrondi_impot_pas' => $request->arrondi_impot_pas ?: 1,
                'arrondi_impot_mode' => $request->arrondi_impot_mode,
                'reduction_impot_taux_revenu' => $request->reduction_impot_taux_revenu ?: null,
                'deduction_par_personne_a_charge' => $request->deduction_par_personne_a_charge ?: null,
                'max_personnes_a_charge' => $request->max_personnes_a_charge ?: null,
                'reduction_impot_taux_marie' => $request->reduction_impot_taux_marie ?: null,
                'reductions_charges_famille' => $reductions ?: null,
                'conjoint_a_charge' => $request->boolean('conjoint_a_charge'),
                'notes' => $request->notes,
            ]);

            $tranchesIds = [];
            if ($request->has('tranches') && is_array($request->tranches)) {
                $tranchesTriees = collect($request->tranches)
                    ->sortBy(fn ($t) => (float) ($t['seuil_min'] ?? 0))
                    ->values();
                $numero = 0;
                foreach ($tranchesTriees as $trancheData) {
                    if (!isset($trancheData['seuil_min']) || $trancheData['seuil_min'] === '') {
                        continue;
                    }

                    $donnees = [
                        'regime_fiscal_id' => $regime->id,
                        'numero' => ++$numero,
                        'seuil_min' => $trancheData['seuil_min'],
                        'seuil_max' => ($trancheData['seuil_max'] ?? null) ?: null,
                        'taux' => $trancheData['taux'],
                    ];

                    if (!empty($trancheData['id'])) {
                        $tranche = $regime->tranches()->find($trancheData['id']);
                        $tranche?->update($donnees);
                        $tranchesIds[] = $tranche?->id;
                    } else {
                        $tranche = TrancheImpot::create($donnees);
                        $tranchesIds[] = $tranche->id;
                    }
                }
            }
            $regime->tranches()->whereNotIn('id', array_filter($tranchesIds))->delete();

            $cotisationsIds = [];
            if ($request->has('cotisations') && is_array($request->cotisations)) {
                $ordre = 0;
                foreach (array_values($request->cotisations) as $cotisationData) {
                    if (empty($cotisationData['nom'])) {
                        continue;
                    }

                    $donnees = [
                        'regime_fiscal_id' => $regime->id,
                        'nom' => $cotisationData['nom'],
                        'taux_salarial' => $cotisationData['taux_salarial'] ?? 0,
                        'taux_patronal' => $cotisationData['taux_patronal'] ?? 0,
                        'plafond_mensuel' => ($cotisationData['plafond_mensuel'] ?? null) ?: null,
                        'assiette' => $cotisationData['assiette'] ?? CotisationSociale::ASSIETTE_BRUT,
                        'deductible_impot' => !empty($cotisationData['deductible_impot']),
                        'ordre' => ++$ordre,
                    ];

                    if (!empty($cotisationData['id'])) {
                        $cotisation = $regime->cotisations()->find($cotisationData['id']);
                        $cotisation?->update($donnees);
                        $cotisationsIds[] = $cotisation?->id;
                    } else {
                        $cotisation = CotisationSociale::create($donnees);
                        $cotisationsIds[] = $cotisation->id;
                    }
                }
            }
            $regime->cotisations()->whereNotIn('id', array_filter($cotisationsIds))->delete();
        });

        return redirect()->route('configurations-fiscales.index')
            ->with('notification', ['type' => 'success', 'message' => 'Régime fiscal mis à jour']);
    }

    /**
     * Active ce regime et desactive tous les autres : un seul regime fiscal actif a
     * la fois pour tout le systeme.
     */
    public function activer(RegimeFiscal $regime)
    {
        DB::transaction(function () use ($regime) {
            RegimeFiscal::where('id', '!=', $regime->id)->update(['actif' => false]);
            $regime->update(['actif' => true]);
        });

        return redirect()->route('configurations-fiscales.index')
            ->with('notification', ['type' => 'success', 'message' => "Régime fiscal \"{$regime->nom_affichage}\" activé"]);
    }

    /**
     * Verifie que les tranches sont contigues et croissantes : la borne haute de
     * chaque tranche doit etre la borne basse de la suivante, et il ne peut y avoir
     * qu'une seule tranche sans borne haute (la derniere).
     */
    private function validerTranches(array $tranches): ?string
    {
        $tranches = array_values(array_filter($tranches, fn ($t) => isset($t['seuil_min']) && $t['seuil_min'] !== ''));

        if (empty($tranches)) {
            return null;
        }

        usort($tranches, fn ($a, $b) => (float) $a['seuil_min'] <=> (float) $b['seuil_min']);

        $nbSansSeuilMax = 0;
        foreach ($tranches as $index => $tranche) {
            if (empty($tranche['seuil_max'])) {
                $nbSansSeuilMax++;
            } elseif ((float) $tranche['seuil_max'] <= (float) $tranche['seuil_min']) {
                return 'Le seuil maximum de chaque tranche doit être supérieur à son seuil minimum';
            }

            if ($index > 0) {
                $precedente = $tranches[$index - 1];
                $seuilMaxPrecedent = $precedente['seuil_max'] ?? null;
                if ($seuilMaxPrecedent !== null && (float) $seuilMaxPrecedent !== (float) $tranche['seuil_min']) {
                    return 'Les tranches doivent se suivre sans chevauchement ni trou (le seuil max d\'une tranche doit être le seuil min de la suivante)';
                }
            }
        }

        if ($nbSansSeuilMax !== 1) {
            return 'Une seule tranche (la dernière) doit avoir un seuil maximum vide (illimité)';
        }

        return null;
    }
}
