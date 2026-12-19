@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    <i class="fa fa-chart-bar mr-2"></i>Bilan de pointage — {{ trim($professeur->nom . ' ' . $professeur->prenom) }}
                </h1>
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
                <form method="GET" action="{{ route('pointage.bilan', $professeur) }}" class="form-inline">
                    <label class="mr-2">Mois :</label>
                    <input type="month" name="mois" class="form-control mr-2"
                           value="{{ $mois->format('Y-m') }}"
                           max="{{ now()->format('Y-m') }}"
                           onchange="this.form.submit()">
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
@endsection
