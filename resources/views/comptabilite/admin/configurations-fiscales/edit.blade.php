@extends('layouts.dashboard')

@php
    // Affiche 3.60 -> 3.6 et 900000.00 -> 900000 dans les champs.
    $num = function ($v) {
        if ($v === null || $v === '') {
            return '';
        }
        $s = (string) $v;
        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    };

    $tranches = old('tranches', $regime->tranches->map->only(['id', 'seuil_min', 'seuil_max', 'taux'])->all());
    $cotisations = old('cotisations', $regime->cotisations
        ->map->only(['id', 'nom', 'taux_salarial', 'taux_patronal', 'plafond_mensuel', 'assiette', 'deductible_impot'])
        ->all());
    $reductions = old('reductions', $regime->reductions_charges_famille ?? []);
    $estAnnuel = old('periodicite_bareme', $regime->periodicite_bareme) === 'annuel';
@endphp

@section('main-content')
    <style>
        .fiscal-table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; font-weight: 600; white-space: nowrap; }
        .fiscal-table td { vertical-align: middle; }
        .fiscal-table .col-actions { width: 1%; text-align: center; }
        .fiscal-table .col-num { width: 1%; color: #6c757d; font-weight: 600; text-align: center; }
        .fiscal-table .input-group { flex-wrap: nowrap; }
        .fiscal-table .input-rate { min-width: 80px; }
        .fiscal-table .input-amount { min-width: 120px; }
        .fiscal-table .input-name { min-width: 240px; }
        .fiscal-table .empty-row td { color: #6c757d; text-align: center; font-style: italic; padding: 1.25rem; }
        .fiscal-section-title { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; font-weight: 600; margin-bottom: .75rem; }
        .fiscal-save-bar { position: sticky; bottom: 0; z-index: 10; background: #fff; border-top: 1px solid #e4e7ed; box-shadow: 0 -4px 12px rgba(0, 0, 0, .04); padding: .85rem 1.25rem; margin: 0 -1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
    </style>

    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="flex-sm-fill">
                    <h1 class="h3 my-2">{{ $regime->nom_affichage }}</h1>
                    <div>
                        <span class="badge badge-primary">{{ $regime->nom_impot }}</span>
                        <span class="badge badge-secondary">Barème {{ $regime->estAnnuel() ? 'annuel' : 'mensuel' }}</span>
                        @if ($regime->actif)
                            <span class="badge badge-success">Régime en vigueur</span>
                        @endif
                    </div>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('configurations-fiscales.index') }}">Configuration fiscale</a></li>
                        <li class="breadcrumb-item">Modifier</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'error' ? 'danger' : $notification['type'] }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <p class="font-w600 mb-1">Le formulaire contient des erreurs :</p>
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="alert alert-warning d-flex align-items-start">
            <i class="fa fa-exclamation-triangle mt-1 mr-2"></i>
            <div>
                Valeurs indicatives à vérifier auprès des textes en vigueur (loi de finances, caisse sociale) avant toute utilisation.
                Les seuils du barème, le plafond d'abattement et l'arrondi de la base s'expriment sur la période du barème
                (<strong id="periode-label">{{ $estAnnuel ? 'par année' : 'par mois' }}</strong>).
            </div>
        </div>

        <form action="{{ route('configurations-fiscales.update', $regime) }}" method="POST">
            @csrf
            @method('PUT')

            {{-- Informations générales --}}
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-info-circle text-muted mr-2"></i>Informations générales</h3>
                </div>
                <div class="block-content">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="nom_impot">Nom de l'impôt <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('nom_impot') is-invalid @enderror"
                                       id="nom_impot" name="nom_impot" value="{{ old('nom_impot', $regime->nom_impot) }}" required>
                                @error('nom_impot')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="nom_affichage">Nom affiché <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('nom_affichage') is-invalid @enderror"
                                       id="nom_affichage" name="nom_affichage" value="{{ old('nom_affichage', $regime->nom_affichage) }}" required>
                                @error('nom_affichage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"
                                  placeholder="Références réglementaires, date de mise à jour…">{{ old('notes', $regime->notes) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Paramètres de calcul --}}
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-calculator text-muted mr-2"></i>Paramètres de calcul</h3>
                </div>
                <div class="block-content">
                    <div class="row">
                        <div class="col-lg-4 mb-3">
                            <div class="fiscal-section-title">Barème</div>
                            <div class="form-group">
                                <label for="periodicite_bareme">Seuils exprimés</label>
                                <select class="form-control" id="periodicite_bareme" name="periodicite_bareme">
                                    <option value="mensuel" @selected(! $estAnnuel)>Par mois</option>
                                    <option value="annuel" @selected($estAnnuel)>Par année (salaire annualisé, impôt ÷ 12)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="reduction_impot_taux_revenu">Réduction d'impôt sur le revenu imposable</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="reduction_impot_taux_revenu" name="reduction_impot_taux_revenu"
                                           value="{{ $num(old('reduction_impot_taux_revenu', $regime->reduction_impot_taux_revenu)) }}" placeholder="Aucune">
                                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                                </div>
                                <small class="form-text text-muted">Retranchée de l'impôt (ex. Mali : 2 % de la base).</small>
                            </div>
                        </div>

                        <div class="col-lg-4 mb-3">
                            <div class="fiscal-section-title">Abattement forfaitaire</div>
                            <div class="form-group">
                                <label for="taux_abattement_forfaitaire">Taux</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" max="100" class="form-control"
                                           id="taux_abattement_forfaitaire" name="taux_abattement_forfaitaire"
                                           value="{{ $num(old('taux_abattement_forfaitaire', $regime->taux_abattement_forfaitaire)) }}" placeholder="Aucun">
                                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="plafond_abattement_forfaitaire">Plafond <span class="text-muted font-w400 js-periode">({{ $estAnnuel ? 'par année' : 'par mois' }})</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" class="form-control"
                                           id="plafond_abattement_forfaitaire" name="plafond_abattement_forfaitaire"
                                           value="{{ $num(old('plafond_abattement_forfaitaire', $regime->plafond_abattement_forfaitaire)) }}" placeholder="Illimité">
                                    <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                                </div>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="abattement_apres_cotisations" name="abattement_apres_cotisations" value="1"
                                       @checked(old('abattement_apres_cotisations', $regime->abattement_apres_cotisations))>
                                <label class="custom-control-label" for="abattement_apres_cotisations">Calculé après déduction des cotisations</label>
                            </div>
                        </div>

                        <div class="col-lg-4 mb-3">
                            <div class="fiscal-section-title">Arrondis</div>
                            <div class="form-group">
                                <label for="arrondi_base_imposable">Base imposable, à l'inférieur <span class="text-muted font-w400 js-periode">({{ $estAnnuel ? 'par année' : 'par mois' }})</span></label>
                                <div class="input-group">
                                    <input type="number" step="1" min="1" class="form-control" id="arrondi_base_imposable" name="arrondi_base_imposable"
                                           value="{{ old('arrondi_base_imposable', $regime->arrondi_base_imposable) }}" placeholder="Aucun (ex. 1000)">
                                    <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-5">
                                    <label for="arrondi_impot_pas">Impôt</label>
                                    <div class="input-group">
                                        <input type="number" step="1" min="1" class="form-control" id="arrondi_impot_pas" name="arrondi_impot_pas"
                                               value="{{ old('arrondi_impot_pas', $regime->arrondi_impot_pas) }}" placeholder="1">
                                        <div class="input-group-append"><span class="input-group-text">F</span></div>
                                    </div>
                                </div>
                                <div class="form-group col-7">
                                    <label for="arrondi_impot_mode">Sens</label>
                                    <select class="form-control" id="arrondi_impot_mode" name="arrondi_impot_mode">
                                        <option value="plus_proche" @selected(old('arrondi_impot_mode', $regime->arrondi_impot_mode) === 'plus_proche')>Au plus proche</option>
                                        <option value="inferieur" @selected(old('arrondi_impot_mode', $regime->arrondi_impot_mode) === 'inferieur')>À l'inférieur</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Charges de famille --}}
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-users text-muted mr-2"></i>Charges de famille</h3>
                </div>
                <div class="block-content">
                    <p class="text-muted font-size-sm">
                        Le nombre de personnes à charge et la situation « marié(e) » se renseignent sur la fiche salaire de chaque employé.
                    </p>
                    <div class="row">
                        <div class="col-lg-5 mb-3">
                            <div class="fiscal-section-title">Déduction de la base imposable</div>
                            <div class="form-row">
                                <div class="form-group col-7">
                                    <label for="deduction_par_personne_a_charge">Par personne et par mois</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" class="form-control" id="deduction_par_personne_a_charge" name="deduction_par_personne_a_charge"
                                               value="{{ $num(old('deduction_par_personne_a_charge', $regime->deduction_par_personne_a_charge)) }}" placeholder="Aucune">
                                        <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                                    </div>
                                </div>
                                <div class="form-group col-5">
                                    <label for="max_personnes_a_charge">Maximum</label>
                                    <div class="input-group">
                                        <input type="number" step="1" min="1" max="20" class="form-control" id="max_personnes_a_charge" name="max_personnes_a_charge"
                                               value="{{ old('max_personnes_a_charge', $regime->max_personnes_a_charge) }}" placeholder="Illimité">
                                        <div class="input-group-append"><span class="input-group-text">pers.</span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="reduction_impot_taux_marie">Réduction d'impôt pour un salarié marié</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="reduction_impot_taux_marie" name="reduction_impot_taux_marie"
                                           value="{{ $num(old('reduction_impot_taux_marie', $regime->reduction_impot_taux_marie)) }}" placeholder="Aucune">
                                    <div class="input-group-append"><span class="input-group-text">% de l'impôt</span></div>
                                </div>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="conjoint_a_charge" name="conjoint_a_charge" value="1"
                                       @checked(old('conjoint_a_charge', $regime->conjoint_a_charge))>
                                <label class="custom-control-label" for="conjoint_a_charge">Le conjoint compte comme une personne à charge</label>
                            </div>
                        </div>

                        <div class="col-lg-7 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fiscal-section-title mb-0">Réduction d'impôt selon les personnes à charge</div>
                                <button type="button" class="btn btn-sm btn-outline-primary js-add-row" data-table="reductions">
                                    <i class="fa fa-plus mr-1"></i>Ajouter
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered fiscal-table mb-1 table-app-grid" id="table-reductions">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>À partir de</th>
                                            <th>Réduction de l'impôt</th>
                                            <th class="col-actions"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($reductions as $i => $reduction)
                                            <tr>
                                                <td>
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" step="1" min="1" max="20" class="form-control" name="reductions[{{ $i }}][personnes]"
                                                               value="{{ $reduction['personnes'] ?? '' }}" required>
                                                        <div class="input-group-append"><span class="input-group-text">personne(s)</span></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" step="0.01" min="0" max="100" class="form-control" name="reductions[{{ $i }}][taux]"
                                                               value="{{ $num($reduction['taux'] ?? '') }}" required>
                                                        <div class="input-group-append"><span class="input-group-text">%</span></div>
                                                    </div>
                                                </td>
                                                <td class="col-actions"><x-action-button class="js-remove-row" title="Supprimer cette ligne" /></td>
                                            </tr>
                                        @endforeach
                                        <tr class="empty-row" @if (count($reductions)) style="display: none;" @endif>
                                            <td colspan="3">Aucune réduction</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-muted">Au-delà de la dernière ligne, le taux de la dernière ligne s'applique.</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Barème progressif --}}
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">
                        <i class="fa fa-layer-group text-muted mr-2"></i>Barème progressif
                        <small class="text-muted js-periode">({{ $estAnnuel ? 'par année' : 'par mois' }})</small>
                    </h3>
                    <div class="block-options">
                        <button type="button" class="btn btn-sm btn-outline-primary js-add-row" data-table="tranches">
                            <i class="fa fa-plus mr-1"></i>Ajouter une tranche
                        </button>
                    </div>
                </div>
                <div class="block-content">
                    <p class="text-muted font-size-sm">
                        Les tranches doivent se suivre sans trou ni chevauchement. Laissez « Jusqu'à » vide pour la dernière tranche (illimitée).
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered fiscal-table table-app-grid" id="table-tranches">
                            <thead class="thead-light">
                                <tr>
                                    <th class="col-num">#</th>
                                    <th>De</th>
                                    <th>Jusqu'à</th>
                                    <th>Taux</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tranches as $i => $tranche)
                                    <tr>
                                        <td class="col-num js-row-num">{{ $loop->iteration }}</td>
                                        <td>
                                            @if (!empty($tranche['id']))
                                                <input type="hidden" name="tranches[{{ $i }}][id]" value="{{ $tranche['id'] }}">
                                            @endif
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" class="form-control input-amount" name="tranches[{{ $i }}][seuil_min]"
                                                       value="{{ $num($tranche['seuil_min'] ?? '') }}" required>
                                                <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" class="form-control input-amount" name="tranches[{{ $i }}][seuil_max]"
                                                       value="{{ $num($tranche['seuil_max'] ?? '') }}" placeholder="Illimité">
                                                <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="100" class="form-control input-rate" name="tranches[{{ $i }}][taux]"
                                                       value="{{ $num($tranche['taux'] ?? '') }}" required>
                                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                                            </div>
                                        </td>
                                        <td class="col-actions"><x-action-button class="js-remove-row" title="Supprimer cette tranche" /></td>
                                    </tr>
                                @endforeach
                                <tr class="empty-row" @if (count($tranches)) style="display: none;" @endif>
                                    <td colspan="5">Aucune tranche : l'impôt sera nul</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Cotisations sociales --}}
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-hand-holding-usd text-muted mr-2"></i>Cotisations sociales</h3>
                    <div class="block-options">
                        <button type="button" class="btn btn-sm btn-outline-primary js-add-row" data-table="cotisations">
                            <i class="fa fa-plus mr-1"></i>Ajouter une cotisation
                        </button>
                    </div>
                </div>
                <div class="block-content">
                    <p class="text-muted font-size-sm">
                        Taux en % de l'assiette. « Déductible » : la part salariale est retirée de la base imposable.
                        L'assiette « net après impôt » sert aux contributions prélevées après l'impôt (ex. Fonds de soutien patriotique).
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered fiscal-table table-app-grid" id="table-cotisations">
                            <thead class="thead-light">
                                <tr>
                                    <th>Libellé</th>
                                    <th>Part salarié</th>
                                    <th>Part employeur</th>
                                    <th>Plafond mensuel</th>
                                    <th>Assiette</th>
                                    <th class="text-center">Déductible</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cotisations as $i => $cotisation)
                                    <tr>
                                        <td>
                                            @if (!empty($cotisation['id']))
                                                <input type="hidden" name="cotisations[{{ $i }}][id]" value="{{ $cotisation['id'] }}">
                                            @endif
                                            <input type="text" class="form-control form-control-sm input-name" name="cotisations[{{ $i }}][nom]"
                                                   value="{{ $cotisation['nom'] ?? '' }}" title="{{ $cotisation['nom'] ?? '' }}" placeholder="Ex. CNSS pensions" required>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="100" class="form-control input-rate" name="cotisations[{{ $i }}][taux_salarial]"
                                                       value="{{ $num($cotisation['taux_salarial'] ?? '') }}" placeholder="0" required>
                                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="100" class="form-control input-rate" name="cotisations[{{ $i }}][taux_patronal]"
                                                       value="{{ $num($cotisation['taux_patronal'] ?? '') }}" placeholder="0" required>
                                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" class="form-control input-amount" name="cotisations[{{ $i }}][plafond_mensuel]"
                                                       value="{{ $num($cotisation['plafond_mensuel'] ?? '') }}" placeholder="Aucun">
                                                <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <select class="form-control form-control-sm" name="cotisations[{{ $i }}][assiette]">
                                                <option value="brut" @selected(($cotisation['assiette'] ?? 'brut') !== 'net_apres_impot')>Brut</option>
                                                <option value="net_apres_impot" @selected(($cotisation['assiette'] ?? 'brut') === 'net_apres_impot')>Net après impôt</option>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <div class="custom-control custom-checkbox d-inline-block">
                                                <input type="checkbox" class="custom-control-input" id="deductible-{{ $i }}"
                                                       name="cotisations[{{ $i }}][deductible_impot]" value="1" @checked(!empty($cotisation['deductible_impot']))>
                                                <label class="custom-control-label" for="deductible-{{ $i }}"><span class="sr-only">Déductible</span></label>
                                            </div>
                                        </td>
                                        <td class="col-actions"><x-action-button class="js-remove-row" title="Supprimer cette cotisation" /></td>
                                    </tr>
                                @endforeach
                                <tr class="empty-row" @if (count($cotisations)) style="display: none;" @endif>
                                    <td colspan="7">Aucune cotisation</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="block-content pt-0">
                    <div class="fiscal-save-bar">
                        <span class="text-muted font-size-sm d-none d-md-inline">
                            <i class="fa fa-info-circle mr-1"></i>Les montants prévus des salaires sont recalculés dès l'enregistrement.
                        </span>
                        <div class="ml-auto">
                            <x-back-button :fallback="route('configurations-fiscales.index')" label="Annuler" class="btn btn-alt-secondary mr-1" />
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-check mr-1"></i>Enregistrer les modifications
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Modèles de lignes : __I__ est remplacé par un index unique à l'ajout. --}}
    <template id="tpl-reductions">
        <tr>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="1" min="1" max="20" class="form-control" name="reductions[__I__][personnes]" required>
                    <div class="input-group-append"><span class="input-group-text">personne(s)</span></div>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" max="100" class="form-control" name="reductions[__I__][taux]" required>
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
            </td>
            <td class="col-actions"><x-action-button class="js-remove-row" title="Supprimer cette ligne" /></td>
        </tr>
    </template>

    <template id="tpl-tranches">
        <tr>
            <td class="col-num js-row-num"></td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" class="form-control input-amount" name="tranches[__I__][seuil_min]" required>
                    <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" class="form-control input-amount" name="tranches[__I__][seuil_max]" placeholder="Illimité">
                    <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" max="100" class="form-control input-rate" name="tranches[__I__][taux]" required>
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
            </td>
            <td class="col-actions"><x-action-button class="js-remove-row" title="Supprimer cette tranche" /></td>
        </tr>
    </template>

    <template id="tpl-cotisations">
        <tr>
            <td>
                <input type="text" class="form-control form-control-sm input-name" name="cotisations[__I__][nom]" placeholder="Ex. CNSS pensions" required>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" max="100" class="form-control input-rate" name="cotisations[__I__][taux_salarial]" placeholder="0" required>
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" max="100" class="form-control input-rate" name="cotisations[__I__][taux_patronal]" placeholder="0" required>
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" class="form-control input-amount" name="cotisations[__I__][plafond_mensuel]" placeholder="Aucun">
                    <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                </div>
            </td>
            <td>
                <select class="form-control form-control-sm" name="cotisations[__I__][assiette]">
                    <option value="brut" selected>Brut</option>
                    <option value="net_apres_impot">Net après impôt</option>
                </select>
            </td>
            <td class="text-center">
                <div class="custom-control custom-checkbox d-inline-block">
                    <input type="checkbox" class="custom-control-input" id="deductible-__I__" name="cotisations[__I__][deductible_impot]" value="1">
                    <label class="custom-control-label" for="deductible-__I__"><span class="sr-only">Déductible</span></label>
                </div>
            </td>
            <td class="col-actions"><x-action-button class="js-remove-row" title="Supprimer cette cotisation" /></td>
        </tr>
    </template>

    <script>
        (function () {
            let prochainIndex = Date.now();

            function rafraichir(tbody) {
                const lignes = tbody.querySelectorAll('tr:not(.empty-row)');
                tbody.querySelector('.empty-row').style.display = lignes.length ? 'none' : '';
                lignes.forEach(function (tr, i) {
                    const num = tr.querySelector('.js-row-num');
                    if (num) {
                        num.textContent = i + 1;
                    }
                });
            }

            document.querySelectorAll('.js-add-row').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const nom = btn.dataset.table;
                    const tbody = document.querySelector('#table-' + nom + ' tbody');
                    const html = document.getElementById('tpl-' + nom).innerHTML.replace(/__I__/g, prochainIndex++);
                    tbody.querySelector('.empty-row').insertAdjacentHTML('beforebegin', html);
                    rafraichir(tbody);
                    const lignes = tbody.querySelectorAll('tr:not(.empty-row)');
                    lignes[lignes.length - 1].querySelector('input:not([type=hidden])')?.focus();
                });
            });

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.js-remove-row');
                if (!btn) {
                    return;
                }
                const tr = btn.closest('tr');
                const tbody = tr.parentElement;
                tr.remove();
                rafraichir(tbody);
            });

            const periodicite = document.getElementById('periodicite_bareme');
            periodicite.addEventListener('change', function () {
                const libelle = periodicite.value === 'annuel' ? 'par année' : 'par mois';
                document.getElementById('periode-label').textContent = libelle;
                document.querySelectorAll('.js-periode').forEach(function (el) {
                    el.textContent = '(' + libelle + ')';
                });
            });
        })();
    </script>
@endsection
