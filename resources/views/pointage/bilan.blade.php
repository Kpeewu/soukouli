@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('pointage.index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        <i class="fa fa-chart-bar mr-2"></i>Bilan de pointage — {{ trim($professeur->nom . ' ' . $professeur->prenom) }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item"><a href="{{ route('pointage.index') }}">Pointage</a></li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Bilan</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

        {{-- Sélecteur de mois --}}
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <form method="GET" action="{{ route('pointage.bilan', $professeur) }}" id="form-mois" class="form-inline">
                    <label class="mr-2 mb-0" for="mois-picker">Mois :</label>
                    <div class="input-group" style="max-width: 220px;">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fa fa-calendar-alt"></i>
                            </span>
                        </div>
                        <input type="text" id="mois-picker" name="mois" class="form-control font-w600 text-center"
                               value="{{ $mois->format('Y-m') }}">
                    </div>
                </form>
            </div>
        </div>

        {{-- Carte récapitulative --}}
        <div class="row">
            <div class="col-md-3">
                <div class="block block-rounded text-center">
                    <div class="block-content block-content-full">
                        <div class="font-size-h2 font-w700 text-success">{{ number_format($bilan['heures_validees_present'], 1) }}h</div>
                        <div class="font-size-sm text-muted">Heures effectuées</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="block block-rounded text-center">
                    <div class="block-content block-content-full">
                        <div class="font-size-h2 font-w700 text-danger">{{ number_format($bilan['heures_validees_absent'], 1) }}h</div>
                        <div class="font-size-sm text-muted">Heures d'absence</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="block block-rounded text-center">
                    <div class="block-content block-content-full">
                        <div class="font-size-h2 font-w700 text-warning">{{ number_format($bilan['heures_en_attente'], 1) }}h</div>
                        <div class="font-size-sm text-muted">En attente de validation</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="block block-rounded text-center">
                    <div class="block-content block-content-full">
                        <div class="font-size-h2 font-w700 text-primary">{{ number_format($bilan['salaire_calcule'], 0, ',', ' ') }}</div>
                        <div class="font-size-sm text-muted">Salaire calculé (FCFA)</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Info taux horaire --}}
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="row text-center">
                    <div class="col-md-4">
                        <strong>Taux horaire :</strong> {{ number_format($bilan['taux_horaire'], 0, ',', ' ') }} FCFA/h
                    </div>
                    <div class="col-md-4">
                        <strong>Total pointages :</strong> {{ $bilan['nb_pointages_total'] }}
                        ({{ $bilan['nb_pointages_valides'] }} validés, {{ $bilan['nb_pointages_en_attente'] }} en attente)
                    </div>
                    <div class="col-md-4">
                        <strong>Calcul :</strong>
                        {{ number_format($bilan['heures_validees_present'], 1) }}h × {{ number_format($bilan['taux_horaire'], 0, ',', ' ') }} FCFA
                        = {{ number_format($bilan['salaire_calcule'], 0, ',', ' ') }} FCFA
                    </div>
                </div>
            </div>
        </div>

        {{-- Tableau détaillé --}}
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Détail des pointages — {{ $mois->translatedFormat('F Y') }}</h3>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Horaire</th>
                                <th>Matière</th>
                                <th>Classe</th>
                                <th class="text-center">Durée</th>
                                <th class="text-center">Statut</th>
                                <th class="text-center">Validation</th>
                                <th>Commentaire</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pointages as $p)
                                <tr>
                                    <td>{{ $p->date->translatedFormat('D d/m') }}</td>
                                    <td>{{ substr($p->seance->heure_debut, 0, 5) }} – {{ substr($p->seance->heure_fin, 0, 5) }}</td>
                                    <td>{{ $p->seance->cours->matiere->nom ?? '—' }}</td>
                                    <td>{{ $p->seance->cours->classe->nom ?? '—' }}</td>
                                    <td class="text-center">{{ number_format($p->duree_minutes / 60, 1) }}h</td>
                                    <td class="text-center">
                                        @if ($p->statut === 'present')
                                            <span class="badge badge-success">Présent</span>
                                        @else
                                            <span class="badge badge-danger">Absent</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($p->valide)
                                            <span class="badge badge-info" title="Validé par {{ $p->validePar?->username ?? '?' }} le {{ $p->valide_le?->format('d/m/Y H:i') }}">
                                                <i class="fa fa-shield-alt mr-1"></i>Validé
                                            </span>
                                        @else
                                            <span class="badge badge-warning">En attente</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $p->commentaire }}</small></td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted p-3" colspan="8">Aucun pointage enregistré pour ce mois.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="text-center mb-4">
            <a href="{{ route('pointage.saisie', $professeur) }}" class="btn btn-alt-primary">
                <i class="fa fa-edit mr-1"></i>Saisir le pointage
            </a>
            @if (!$estSonPropreProfil)
                <a href="{{ route('pointage.index') }}" class="btn btn-alt-secondary ml-2">
                    <i class="fa fa-arrow-left mr-1"></i>Retour à la liste
                </a>
            @endif
        </div>

    </div>

    <style>
        .flatpickr-calendar.flatpickr-monthSelect-theme-light {
            width: 270px;
            box-shadow: 1px 0 0 #e6e6e6, -1px 0 0 #e6e6e6, 0 1px 0 #e6e6e6, 0 -1px 0 #e6e6e6, 0 3px 13px rgba(0, 0, 0, .08);
        }

        .flatpickr-monthSelect-months {
            display: flex;
            flex-wrap: wrap;
            margin: 10px 1px 3px 1px;
        }

        .flatpickr-monthSelect-month {
            background: none;
            border: 0;
            border-radius: 4px;
            box-sizing: border-box;
            color: #393939;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 400;
            margin: 2px;
            padding: 10px 0;
            text-align: center;
            width: calc(33.333% - 4px);
        }

        .flatpickr-monthSelect-month.disabled {
            color: #e6e6e6;
            cursor: not-allowed;
        }

        .flatpickr-monthSelect-month:not(.disabled):hover,
        .flatpickr-monthSelect-month:not(.disabled):focus {
            background: #e6e6e6;
            outline: 0;
        }

        .flatpickr-monthSelect-month.selected {
            background-color: #569ff7;
            color: #fff;
        }
    </style>

    <script src="{{ asset('assets/js/plugins/flatpickr/l10n/fr.js') }}" defer></script>
    <script src="{{ asset('assets/js/plugins/flatpickr/plugins/monthSelect/index.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            flatpickr('#mois-picker', {
                locale: 'fr',
                maxDate: new Date(),
                defaultDate: '{{ $mois->format('Y-m') }}',
                altInput: true,
                altInputClass: 'form-control font-w600 text-center',
                plugins: [
                    new monthSelectPlugin({
                        shorthand: false,
                        dateFormat: 'Y-m',
                        altFormat: 'F Y',
                    }),
                ],
                onChange: function () {
                    document.getElementById('form-mois').submit();
                },
            });
        });
    </script>
@endsection
