@extends('layouts.dashboard')

@section('main-content')
    <style>
        .edt-grid {
            table-layout: fixed;
        }
        .edt-grid th:first-child {
            width: 100px;
        }
        .edt-grid td,
        .edt-grid th {
            vertical-align: middle;
            padding: 4px 5px;
            font-size: 0.75rem;
            overflow: hidden;
        }
        .edt-grid td {
            height: 85px;
        }
        .edt-grid td .font-w600 {
            font-size: 0.75rem;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .edt-grid td .font-size-sm,
        .edt-grid td .text-muted {
            font-size: 0.65rem;
        }
        .edt-grid td .badge {
            font-size: 0.6rem;
        }
        .edt-grid td .form-control-sm {
            font-size: 0.7rem;
            height: calc(1.5em + 0.3rem + 2px);
            padding: 0.1rem 0.3rem;
        }
        .edt-grid td .btn-sm {
            font-size: 0.65rem;
            padding: 0.1rem 0.3rem;
        }
        .edt-grid.masquer-samedi .col-samedi {
            display: none;
        }

        /* --- En-tête d'impression (caché à l'écran) --- */
        .print-header {
            display: none;
        }

        /* --- Styles d'impression --- */
        @media print {
            /* Cacher tout sauf la grille */
            body * {
                visibility: hidden;
            }
            .print-zone,
            .print-zone * {
                visibility: visible;
            }
            .print-zone {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .print-header {
                display: flex !important;
                align-items: center;
                padding: 15px 20px;
                margin-bottom: 10px;
                border-bottom: 2px solid #333;
            }
            .print-header-logo {
                width: 70px;
                height: 70px;
                object-fit: contain;
            }
            .print-header-school {
                font-size: 14px;
                font-weight: 700;
                line-height: 1.3;
                text-align: left;
                margin-left: 12px;
            }
            .print-header-classe {
                flex: 1;
                text-align: center;
                font-size: 18px;
                font-weight: 700;
            }
            .edt-grid {
                font-size: 0.7rem !important;
            }
            .edt-grid td {
                height: auto !important;
                padding: 4px 5px !important;
                border: 1px solid #aaa !important;
            }
            .edt-grid th {
                border: 1px solid #aaa !important;
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .edt-grid td .badge,
            .edt-grid td form {
                display: none !important;
            }
            .edt-grid td[style*="background-color"] {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-no-print,
            .block-header,
            .no-print {
                display: none !important;
            }
            .print-legend {
                display: block !important;
                font-size: 0.7rem;
                margin-top: 8px;
                text-align: right;
                color: #666;
            }
            @page {
                size: landscape;
                margin: 10mm;
            }
        }
    </style>
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('emploi_du_temps.overview')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        Emploi du temps — {{ $classe->nom }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Emploi du temps</li>
                        <li class="breadcrumb-item">{{ $classe->promotion->libelleComplet }}</li>
                        <li class="breadcrumb-item">{{ $classe->nom }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'success' ? 'success' : ($notification['type'] === 'warning' ? 'warning' : 'danger') }} alert-dismissable"
                role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        <div class="d-flex justify-content-end mb-3 no-print">
            @if ($canManage)
                <form id="form-generer-emploi-du-temps"
                    action="{{ route('emploi_du_temps.generer', $classe) }}" method="post" class="d-inline mr-2">
                    @csrf
                    <input type="hidden" name="inclure_samedi" id="input-inclure-samedi" value="1">
                    <button class="btn btn-hero-primary" type="submit">
                        <i class="fa fa-magic mr-1"></i>Générer automatiquement
                    </button>
                </form>
                <form id="form-vider-emploi-du-temps"
                    action="{{ route('emploi_du_temps.vider', $classe) }}" method="post" class="d-inline mr-2">
                    @csrf
                    @method('delete')
                    <button class="btn btn-hero-danger" type="submit">
                        <i class="fa fa-trash mr-1"></i>Tout effacer
                    </button>
                </form>
            @endif
            <button type="button" class="btn btn-hero-secondary" onclick="window.print()">
                <i class="fa fa-print mr-1"></i>Imprimer
            </button>
        </div>

        @if (count($conflits) > 0)
            @php $conflitsGroupes = collect($conflits)->groupBy('cours_id'); @endphp
            <div class="block block-rounded block-bordered border-warning mb-4">
                <div class="block-header block-header-default bg-warning-light">
                    <h3 class="block-title">
                        <i class="fa fa-exclamation-triangle mr-2"></i>{{ count($conflits) }} conflit(s) non résolu(s)
                    </h3>
                </div>
                <div class="block-content pb-3">
                    @foreach ($conflitsGroupes as $coursId => $conflitsDuCours)
                        @php
                            $totalManquant = collect($conflitsDuCours)->sum('heures_manquantes');
                            $nomMatiere = $conflitsDuCours->first()['matiere'] ?? '—';
                            $profNom = $conflitsDuCours->first()['professeur'] ?? null;
                            $premierConflit = $conflitsDuCours->first();
                            $blocagesClasse = $premierConflit['blocages_classe'] ?? [];
                            $blocagesClasseReste = $premierConflit['blocages_classe_reste'] ?? 0;
                            $blocagesProf = $premierConflit['blocages_prof'] ?? [];
                            $blocagesProfReste = $premierConflit['blocages_prof_reste'] ?? 0;
                            $blocagesParJour = collect($blocagesClasse)->groupBy('jour');
                            $blocagesProfParJour = collect($blocagesProf)->groupBy('jour');
                        @endphp
                        <div class="p-3 mb-3 border rounded {{ !$loop->last ? '' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="font-w700 font-size-lg">{{ $nomMatiere }}</span>
                                    @if ($profNom)
                                        <span class="text-muted ml-2 font-size-sm">— {{ $profNom }}</span>
                                    @endif
                                </div>
                                <span class="badge badge-pill badge-warning font-size-sm px-3 py-1">{{ number_format($totalManquant, 1) }} h à placer</span>
                            </div>

                            @foreach ($conflitsDuCours as $conflit)
                                <div class="text-danger font-size-sm mb-2">
                                    <i class="fa fa-times-circle mr-1"></i>{{ $conflit['raison'] }}
                                </div>
                            @endforeach

                            @if ($blocagesParJour->isNotEmpty() || $blocagesProfParJour->isNotEmpty())
                                <div class="mt-2">
                                    <div class="font-size-xs text-uppercase text-muted font-w600 mb-1">Créneaux occupés</div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.75rem;">
                                            <tbody>
                                                @foreach ($blocagesParJour as $jour => $blocages)
                                                    <tr>
                                                        <td class="font-w600 text-nowrap py-0 pl-0" style="width: 80px;">{{ ucfirst($jour) }}</td>
                                                        <td class="py-0">
                                                            @foreach ($blocages as $b)
                                                                <span class="badge badge-light border mr-1 mb-1">{{ $b['heure'] }} {{ $b['label'] }}</span>
                                                            @endforeach
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                @if ($blocagesClasseReste > 0)
                                                    <tr>
                                                        <td colspan="2" class="text-muted py-0 pl-0 font-size-xs">… et {{ $blocagesClasseReste }} autre(s)</td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($blocagesProfParJour->isNotEmpty())
                                        <div class="font-size-xs text-uppercase text-muted font-w600 mt-2 mb-1">Professeur occupé ailleurs</div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-borderless mb-0" style="font-size: 0.75rem;">
                                                <tbody>
                                                    @foreach ($blocagesProfParJour as $jour => $blocages)
                                                        <tr>
                                                            <td class="font-w600 text-nowrap py-0 pl-0" style="width: 80px;">{{ ucfirst($jour) }}</td>
                                                            <td class="py-0">
                                                                @foreach ($blocages as $b)
                                                                    <span class="badge badge-light border mr-1 mb-1">{{ $b['heure'] }} {{ $b['label'] }}</span>
                                                                @endforeach
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @if ($blocagesProfReste > 0)
                                                        <tr>
                                                            <td colspan="2" class="text-muted py-0 pl-0 font-size-xs">… et {{ $blocagesProfReste }} autre(s)</td>
                                                        </tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Panneau répartition horaire --}}
        @php
            $coursARepartir = $cours->where('heures_restantes', '>', 0)->sortBy(fn($c) => $c->matiere->intitule ?? $c->nom);
            $coursComplets = $cours->filter(fn($c) => (float) $c->heures_semaine > 0 && $c->heures_restantes <= 0);
        @endphp

        @if ($cours->count() > 0)
            <div class="block block-rounded mb-4">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-clock mr-2"></i>Répartition horaire</h3>
                    @if ($coursComplets->count() > 0)
                        <div class="block-options">
                            <span class="badge badge-success">{{ $coursComplets->count() }} cours complètement placé(s)</span>
                        </div>
                    @endif
                </div>
                <div class="block-content pb-2">
                    @if ($coursARepartir->count() > 0)
                        <div class="row">
                            @foreach ($coursARepartir as $c)
                                <div class="col-md-4 col-lg-3 mb-3">
                                    <div class="font-w600 font-size-sm mb-1">{{ $c->matiere->intitule ?? $c->nom }}</div>
                                    <div class="progress" style="height: 18px;">
                                        @php $pct = $c->heures_semaine > 0 ? min(100, ($c->heures_placees / $c->heures_semaine) * 100) : 0; @endphp
                                        <div class="progress-bar bg-primary" style="width: {{ $pct }}%;">
                                            {{ number_format($c->heures_placees, 1) }} / {{ number_format((float) $c->heures_semaine, 1) }} h
                                        </div>
                                    </div>
                                    <div class="font-size-xs text-muted mt-1">{{ number_format($c->heures_restantes, 1) }} h restante(s)</div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-success mb-2"><i class="fa fa-check-circle mr-1"></i>Tous les cours ont été entièrement placés.</p>
                    @endif
                </div>
            </div>
        @endif

        @php
            $samediADesSeances = collect($grid)->flatten(1)->contains(function ($jourMap) {
                return isset($jourMap['samedi']) && $jourMap['samedi'] !== null;
            });
        @endphp

        <div class="print-zone">
            {{-- En-tête visible uniquement à l'impression --}}
            <div class="print-header">
                <img src="{{ $schoolSettings['school_logo_url'] ?? asset('assets/images/logo2.png') }}" alt="Logo" class="print-header-logo">
                <div class="print-header-school">
                    {{ $schoolSettings['school_full_name'] ?? $schoolSettings['school_name'] ?? 'École' }}
                    @if (!empty($schoolSettings['school_motto']))
                        <br><span style="font-weight: 400; font-size: 11px; font-style: italic;">{{ $schoolSettings['school_motto'] }}</span>
                    @endif
                </div>
                <div class="print-header-classe">
                    Emploi du temps — {{ $classe->nom }}
                    <br><span style="font-size: 12px; font-weight: 400;">{{ $classe->promotion->libelleComplet ?? '' }}</span>
                </div>
            </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default no-print">
                <h3 class="block-title">Grille de la semaine</h3>
                <div class="block-options">
                    <button type="button" class="btn btn-sm btn-alt-secondary" id="btn-toggle-samedi">
                        <i class="fa fa-eye mr-1" id="icon-toggle-samedi"></i>
                        <span id="label-toggle-samedi">{{ $samediADesSeances ? 'Masquer' : 'Afficher' }} le samedi</span>
                    </button>
                </div>
            </div>
            <div class="block-content">
                @if (empty($runs))
                    <div class="alert alert-warning mb-0">
                        La grille horaire n'est pas configurée pour le niveau
                        <strong>{{ $classe->promotion->nom }}</strong>.
                        <a href="{{ route('grille_horaire.edit', $classe->promotion) }}">Configurer maintenant</a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-vcenter edt-grid {{ $samediADesSeances ? '' : 'masquer-samedi' }}" id="table-edt">
                            <thead>
                                <tr>
                                    <th>Horaire</th>
                                    @foreach ($jours as $jour)
                                        <th class="text-center {{ $jour === 'samedi' ? 'col-samedi' : '' }}">{{ ucfirst($jour) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($runs as $runIndex => $run)
                                    @foreach ($run as $slotIndex => $slot)
                                        <tr>
                                            <td class="text-center font-w600">
                                                {{ $slot['heure_debut'] }}–{{ $slot['heure_fin'] }}
                                            </td>
                                            @foreach ($jours as $jour)
                                                @php $seance = $grid[$runIndex][$slotIndex][$jour] ?? null; @endphp
                                                @if ($seance && $seance->cours_id)
                                                    <td class="text-center {{ $seance->origine === 'auto' ? 'bg-info-light' : 'bg-success-light' }} {{ $jour === 'samedi' ? 'col-samedi' : '' }}">
                                                        <div class="font-w600">{{ $seance->cours->matiere->intitule ?? $seance->cours->nom }}</div>
                                                        <div class="font-size-sm text-muted">
                                                            @if ($seance->cours->professeur)
                                                                {{ $seance->cours->professeur->nom }} {{ $seance->cours->professeur->prenom }}
                                                            @else
                                                                Pas de professeur
                                                            @endif
                                                        </div>
                                                        <span class="badge badge-{{ $seance->origine === 'auto' ? 'info' : 'secondary' }}">
                                                            {{ $seance->origine === 'auto' ? 'Auto' : 'Manuel' }}
                                                        </span>
                                                        @if ($canManage)
                                                            <form action="{{ route('emploi_du_temps.supprimer', $seance) }}"
                                                                method="post" class="form-supprimer-creneau mt-1">
                                                                @csrf
                                                                @method('delete')
                                                                <button class="btn btn-sm btn-link text-danger p-0" type="submit">
                                                                    <i class="fa fa-trash-alt"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                @elseif ($seance && !$seance->cours_id)
                                                    <td class="text-center {{ $jour === 'samedi' ? 'col-samedi' : '' }}" style="background-color: #e9ecef;">
                                                        <div class="font-w600">{{ $seance->libelle_devoir }}</div>
                                                        <span class="badge badge-secondary">Devoir</span>
                                                        @if ($canManage)
                                                            <form action="{{ route('emploi_du_temps.supprimer', $seance) }}"
                                                                method="post" class="form-supprimer-creneau mt-1">
                                                                @csrf
                                                                @method('delete')
                                                                <button class="btn btn-sm btn-link text-danger p-0" type="submit">
                                                                    <i class="fa fa-trash-alt"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                @elseif ($canManage)
                                                    <td class="text-center {{ $jour === 'samedi' ? 'col-samedi' : '' }}">
                                                        <form action="{{ route('emploi_du_temps.placer', $classe) }}"
                                                            method="post" class="text-center">
                                                            @csrf
                                                            <input type="hidden" name="jour" value="{{ $jour }}">
                                                            <input type="hidden" name="heure_debut" value="{{ $slot['heure_debut'] }}">
                                                            <input type="hidden" name="heure_fin" value="{{ $slot['heure_fin'] }}">
                                                            <input type="hidden" name="placement_type" value="cours" class="input-placement-type">
                                                            <div class="d-flex align-items-center justify-content-center">
                                                                <select name="cours_id" class="form-control form-control-sm mr-1"
                                                                    style="max-width: 180px;" required>
                                                                    <option value="">+ Cours / Devoir</option>
                                                                    @foreach ($cours->where('heures_restantes', '>', 0) as $c)
                                                                        <option value="{{ $c->id }}">
                                                                            {{ $c->matiere->intitule ?? $c->nom }} ({{ number_format($c->heures_restantes, 1) }}h)
                                                                        </option>
                                                                    @endforeach
                                                                    <option value="__devoir__">Devoir</option>
                                                                </select>
                                                                <button class="btn btn-sm btn-success" type="submit">
                                                                    <i class="fa fa-plus"></i>
                                                                </button>
                                                            </div>
                                                            <input type="text" name="libelle_devoir" placeholder="Libellé du devoir..."
                                                                class="form-control form-control-sm mt-1 input-libelle-devoir"
                                                                style="display:none; max-width: 180px; margin: 0 auto;">
                                                        </form>
                                                    </td>
                                                @else
                                                    <td class="text-center {{ $jour === 'samedi' ? 'col-samedi' : '' }}"></td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    @if (!$loop->last)
                                        <tr class="table-warning pause-row">
                                            <td class="pause-cell text-center font-italic py-1" colspan="{{ count($jours) + 1 }}">
                                                — Pause —
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="font-size-sm text-muted mt-2 mb-0 no-print">
                        <span class="badge badge-secondary">Manuel</span> créneau placé à la main (toujours
                        conservé lors d'une nouvelle génération automatique) —
                        <span class="badge badge-info">Auto</span> créneau placé par l'algorithme —
                        <span class="badge badge-secondary" style="background-color: #e9ecef; color: #495057;">Devoir</span> créneau de devoir (texte libre).
                    </p>
                    <p class="print-legend" style="display: none;">Emploi du temps généré le {{ now()->format('d/m/Y') }}</p>
                @endif
            </div>
        </div>
        </div>{{-- /print-zone --}}
    </div>

    {{-- Modale de confirmation réutilisable --}}
    <div class="modal fade" id="modal-confirmation" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmation-titre"></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p id="confirmation-message" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="button" class="btn" id="confirmation-valider"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modale de progression (génération automatique) --}}
    <div class="modal fade" id="modal-generation-emploi-du-temps" tabindex="-1" role="dialog"
        data-backdrop="static" data-keyboard="false" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body text-center py-4">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="sr-only">Chargement...</span>
                    </div>
                    <p class="mb-3">Génération de l'emploi du temps en cours...</p>
                    <div class="progress" style="height: 20px;">
                        <div id="barre-progression-generation"
                            class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                            role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0"
                            aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // --- Utilitaires modales (vanilla JS, sans $.fn.modal) ---
            function ouvrirModale(id) {
                var modal = document.getElementById(id);
                var backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = id + '-backdrop';
                document.body.appendChild(backdrop);
                document.body.classList.add('modal-open');
                modal.style.display = 'block';
                // Force reflow pour que la transition CSS s'applique
                void modal.offsetHeight;
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');
            }

            function fermerModale(id) {
                var modal = document.getElementById(id);
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
                setTimeout(function () {
                    modal.style.display = 'none';
                    var backdrop = document.getElementById(id + '-backdrop');
                    if (backdrop) backdrop.remove();
                    document.body.classList.remove('modal-open');
                }, 200);
            }

            // Fermer via boutons data-dismiss ou clic sur le backdrop
            document.querySelectorAll('[data-dismiss="modal"]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var modal = btn.closest('.modal');
                    if (modal) fermerModale(modal.id);
                });
            });

            // --- Modale de confirmation réutilisable ---
            var callbackConfirmation = null;

            function confirmer(options) {
                document.getElementById('confirmation-titre').textContent = options.titre;
                document.getElementById('confirmation-message').textContent = options.message;
                var btn = document.getElementById('confirmation-valider');
                btn.textContent = options.bouton || 'Confirmer';
                btn.className = 'btn ' + (options.classe || 'btn-primary');
                callbackConfirmation = options.onConfirm;
                ouvrirModale('modal-confirmation');
            }

            document.getElementById('confirmation-valider').addEventListener('click', function () {
                fermerModale('modal-confirmation');
                if (callbackConfirmation) callbackConfirmation();
            });

            // --- Générer automatiquement ---
            var formGenerer = document.getElementById('form-generer-emploi-du-temps');
            if (formGenerer) {
                formGenerer.addEventListener('submit', function (event) {
                    event.preventDefault();
                    document.getElementById('confirmation-titre').textContent = 'Générer automatiquement';
                    document.getElementById('confirmation-message').innerHTML =
                        'Les créneaux automatiques seront recalculés. Les créneaux placés manuellement sont conservés.'
                        + '<div class="custom-control custom-checkbox mt-3">'
                        + '<input type="checkbox" class="custom-control-input" id="check-inclure-samedi" checked>'
                        + '<label class="custom-control-label" for="check-inclure-samedi">Inclure le samedi</label>'
                        + '</div>';
                    var btn = document.getElementById('confirmation-valider');
                    btn.textContent = 'Générer';
                    btn.className = 'btn btn-primary';
                    callbackConfirmation = function () {
                        var samedi = document.getElementById('check-inclure-samedi');
                        document.getElementById('input-inclure-samedi').value = samedi && samedi.checked ? '1' : '0';

                        ouvrirModale('modal-generation-emploi-du-temps');

                        var barre = document.getElementById('barre-progression-generation');
                        var pourcentage = 0;
                        setInterval(function () {
                            pourcentage = Math.min(90, pourcentage + (90 - pourcentage) * 0.1 + 1);
                            barre.style.width = pourcentage + '%';
                            barre.setAttribute('aria-valuenow', Math.round(pourcentage));
                        }, 200);

                        requestAnimationFrame(function () {
                            requestAnimationFrame(function () {
                                formGenerer.submit();
                            });
                        });
                    };
                    ouvrirModale('modal-confirmation');
                });
            }

            // --- Tout effacer ---
            var formVider = document.getElementById('form-vider-emploi-du-temps');
            if (formVider) {
                formVider.addEventListener('submit', function (event) {
                    event.preventDefault();
                    confirmer({
                        titre: 'Tout effacer',
                        message: 'Cette action supprime définitivement tous les créneaux (manuels et automatiques) de cette classe.',
                        bouton: 'Effacer tout',
                        classe: 'btn-danger',
                        onConfirm: function () {
                            formVider.submit();
                        }
                    });
                });
            }

            // --- Supprimer un créneau ---
            document.querySelectorAll('.form-supprimer-creneau').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var formCible = form;
                    confirmer({
                        titre: 'Supprimer ce créneau',
                        message: 'Voulez-vous supprimer ce créneau ?',
                        bouton: 'Supprimer',
                        classe: 'btn-danger',
                        onConfirm: function () {
                            formCible.submit();
                        }
                    });
                });
            });

            // --- Toggle samedi ---
            var tableEdt = document.getElementById('table-edt');
            var btnToggleSamedi = document.getElementById('btn-toggle-samedi');
            var totalJours = {{ count($jours) }};

            if (btnToggleSamedi && tableEdt) {
                function majLabelSamedi() {
                    var masque = tableEdt.classList.contains('masquer-samedi');
                    document.getElementById('label-toggle-samedi').textContent = masque ? 'Afficher le samedi' : 'Masquer le samedi';
                    document.getElementById('icon-toggle-samedi').className = masque ? 'fa fa-eye-slash mr-1' : 'fa fa-eye mr-1';
                    document.querySelectorAll('.pause-cell').forEach(function (td) {
                        td.colSpan = masque ? totalJours : totalJours + 1;
                    });
                }

                btnToggleSamedi.addEventListener('click', function () {
                    tableEdt.classList.toggle('masquer-samedi');
                    majLabelSamedi();
                });

                majLabelSamedi();
            }

            // --- Toggle devoir / cours dans le dropdown ---
            document.querySelectorAll('select[name="cours_id"]').forEach(function (select) {
                select.addEventListener('change', function () {
                    var form = this.closest('form');
                    var libelleInput = form.querySelector('.input-libelle-devoir');
                    var typeInput = form.querySelector('.input-placement-type');

                    if (this.value === '__devoir__') {
                        libelleInput.style.display = '';
                        libelleInput.required = true;
                        typeInput.value = 'devoir';
                        this.removeAttribute('required');
                    } else {
                        libelleInput.style.display = 'none';
                        libelleInput.required = false;
                        libelleInput.value = '';
                        typeInput.value = 'cours';
                        this.setAttribute('required', '');
                    }
                });
            });
        });
    </script>
@endsection
