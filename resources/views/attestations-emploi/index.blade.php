@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('dashboard')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">Mes attestations d'emploi</h1>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">
                    {{ $notification['message'] }}
                    @if ($id = Session::get('attestation_ouverte'))
                        <a href="{{ route('attestations-emploi.show', $id) }}" target="_blank" class="btn btn-sm btn-success ml-2">
                            <i class="fa fa-file-pdf mr-1"></i>Ouvrir l'attestation
                        </a>
                    @endif
                </p>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title"><i class="fa fa-file-signature mr-2 text-primary"></i>Nouvelle attestation</h3>
            </div>
            <div class="block-content pb-3">
                <p class="text-muted">
                    L'attestation reprend les informations ci-dessous et porte la signature du directeur général.
                    Si une information est inexacte ou manquante, adressez-vous à l'administration.
                </p>
                <table class="table table-sm table-borderless mb-3" style="max-width: 600px;">
                    <tr>
                        <td class="text-muted" style="width: 200px;">Nom et prénom(s)</td>
                        <td class="font-w600">{{ mb_strtoupper((string) $employe['nom']) }} {{ $employe['prenom'] }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Fonction</td>
                        <td>{{ $employe['fonction'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Matricule</td>
                        <td>{{ $employe['matricule'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Date d'embauche</td>
                        <td>
                            @if ($employe['date_embauche'])
                                {{ \Illuminate\Support\Carbon::parse($employe['date_embauche'])->format('d/m/Y') }}
                            @else
                                <span class="text-warning">Non renseignée (n'apparaîtra pas sur l'attestation)</span>
                            @endif
                        </td>
                    </tr>
                </table>

                @if ($motifIndisponibilite)
                    <div class="alert alert-warning mb-0">
                        <i class="fa fa-exclamation-triangle mr-1"></i>
                        {{ $motifIndisponibilite }} La génération d'attestations sera possible une fois ce point réglé.
                    </div>
                @else
                    <form action="{{ route('attestations-emploi.store') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-file-pdf mr-1"></i>Générer une attestation
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title"><i class="fa fa-history mr-2 text-primary"></i>Attestations générées</h3>
            </div>
            <div class="block-content">
                @if ($attestations->isEmpty())
                    <p class="text-muted">Aucune attestation générée pour le moment.</p>
                @else
                    <table class="table table-hover table-vcenter table-app">
                        <thead>
                            <tr>
                                <th>Numéro</th>
                                <th>Date</th>
                                <th>Fonction</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attestations as $attestation)
                                <tr>
                                    <td class="font-w600">{{ $attestation->numero }}</td>
                                    <td>{{ $attestation->generated_at->format('d/m/Y à H:i') }}</td>
                                    <td>{{ $attestation->snapshot['fonction'] ?? '' }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('attestations-emploi.show', $attestation) }}" target="_blank"
                                            class="btn btn-sm btn-alt-primary">
                                            <i class="fa fa-download mr-1"></i>Télécharger
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection
