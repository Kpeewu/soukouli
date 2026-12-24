@extends('layouts.dashboard')

@section('main-content')
    <style>
        .edt-grid { table-layout: fixed; }
        .edt-grid th:first-child { width: 100px; }
        .edt-grid td, .edt-grid th { vertical-align: middle; padding: 4px 5px; font-size: 0.75rem; overflow: hidden; }
        .edt-grid td { height: 70px; }
        .edt-grid td .font-w600 { font-size: 0.75rem; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .edt-grid td .text-muted { font-size: 0.65rem; }
        .edt-grid.masquer-samedi .col-samedi { display: none; }
    </style>

    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    @if (($espace ?? 'eleve') === 'parent')
                        Emploi du temps de {{ $eleve->prenom }}
                    @else
                        Mon emploi du temps
                    @endif
                    @if ($classe)
                        <small class="d-block d-sm-inline-block mt-2 mt-sm-0 font-size-base font-w400 text-muted">{{ $classe->nom }}</small>
                    @endif
                </h1>
            </div>
        </div>
    </div>

    <div class="content">
        @if (!$classe)
            <div class="alert alert-warning">{{ ($espace ?? 'eleve') === 'parent' ? "{$eleve->prenom} n'est inscrit(e)" : "Vous n'êtes inscrit(e)" }} dans aucune classe pour le moment.</div>
        @elseif (empty($runs))
            <div class="alert alert-info">L'emploi du temps de {{ ($espace ?? 'eleve') === 'parent' ? 'sa' : 'votre' }} classe n'est pas encore disponible.</div>
        @else
            @php
                $samediADesSeances = collect($grid)->flatten(1)->contains(fn ($jourMap) => !empty($jourMap['samedi']));
            @endphp
            <div class="block block-rounded">
                <div class="block-content">
                    <div class="table-responsive">
                        <table class="table table-bordered table-vcenter edt-grid {{ $samediADesSeances ? '' : 'masquer-samedi' }} table-app-grid">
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
                                            <td class="text-center font-w600">{{ $slot['heure_debut'] }}–{{ $slot['heure_fin'] }}</td>
                                            @foreach ($jours as $jour)
                                                @php $seance = $grid[$runIndex][$slotIndex][$jour] ?? null; @endphp
                                                @if ($seance && $seance->cours_id)
                                                    <td class="text-center bg-success-light {{ $jour === 'samedi' ? 'col-samedi' : '' }}">
                                                        <div class="font-w600">{{ $seance->cours->matiere->intitule ?? $seance->cours->nom }}</div>
                                                        <div class="text-muted">
                                                            @if ($seance->cours->professeur)
                                                                {{ $seance->cours->professeur->nom }} {{ $seance->cours->professeur->prenom }}
                                                            @endif
                                                        </div>
                                                    </td>
                                                @elseif ($seance)
                                                    <td class="text-center {{ $jour === 'samedi' ? 'col-samedi' : '' }}" style="background-color: #e9ecef;">
                                                        <div class="font-w600">{{ $seance->libelle_devoir }}</div>
                                                        <span class="badge badge-secondary">Devoir</span>
                                                    </td>
                                                @else
                                                    <td class="{{ $jour === 'samedi' ? 'col-samedi' : '' }}"></td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    @if (!$loop->last)
                                        <tr class="table-warning">
                                            <td class="text-center font-italic py-1" colspan="{{ count($jours) + 1 }}">— Pause —</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
