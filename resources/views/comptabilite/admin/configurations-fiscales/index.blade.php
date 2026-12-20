@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    <i class="fa fa-file-invoice mr-2"></i>Configuration fiscale
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item">Configuration</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Fiscalité</a></li>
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

        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle mr-2"></i>
            Les barèmes ci-dessous sont des valeurs <strong>indicatives</strong>, établies à partir de sources en ligne
            non officielles. Vérifiez-les auprès des textes réglementaires en vigueur (Code Général des Impôts, décrets
            CNSS/INPS/VPS) avant toute mise en production, et ajustez-les librement depuis cet écran.
        </div>

        <div class="alert {{ $regimeFiscalApplique ? 'alert-success' : 'alert-secondary' }} d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
            <div class="mb-2 mb-sm-0">
                <i class="fa {{ $regimeFiscalApplique ? 'fa-toggle-on' : 'fa-toggle-off' }} mr-2"></i>
                @if ($regimeFiscalApplique)
                    Les retenues fiscales (cotisations + impôt) sont <strong>appliquées</strong> aux salaires des
                    permanents et du personnel.
                @else
                    Les retenues fiscales ne sont <strong>pas appliquées</strong> : les montants prévus correspondent
                    au salaire brut, quel que soit le régime choisi ci-dessous.
                @endif
            </div>
            <form method="post" action="{{ route('configurations-fiscales.toggle-application') }}">
                @csrf
                <button type="submit" class="btn btn-sm {{ $regimeFiscalApplique ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                    <i class="fa {{ $regimeFiscalApplique ? 'fa-power-off' : 'fa-play' }} mr-1"></i>{{ $regimeFiscalApplique ? 'Désactiver' : 'Activer' }}
                </button>
            </form>
        </div>

        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">Régimes fiscaux disponibles</h3>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Pays</th>
                                <th>Impôt</th>
                                <th class="text-center">Barème</th>
                                <th class="text-center">Tranches</th>
                                <th class="text-center">Cotisations</th>
                                <th class="text-center">Statut</th>
                                <th class="text-center" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($regimes as $regime)
                                <tr>
                                    <td><strong>{{ $regime->nom_affichage }}</strong></td>
                                    <td>{{ $regime->nom_impot }}</td>
                                    <td class="text-center">{{ $regime->estAnnuel() ? 'Annuel' : 'Mensuel' }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $regime->tranches->count() }} tranche(s)</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $regime->cotisations->count() }} cotisation(s)</span>
                                    </td>
                                    <td class="text-center">
                                        @if ($regime->actif)
                                            <span class="badge badge-success">Actif</span>
                                        @else
                                            <span class="badge badge-light border">Inactif</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="row-actions d-flex justify-content-center">
                                            <x-action-link :href="route('configurations-fiscales.edit', $regime)" />
                                            @unless ($regime->actif)
                                                <x-action-button :action="route('configurations-fiscales.activer', $regime)" method="post"
                                                                 variant="primary" icon="fa-check-circle" title="Mettre ce régime en vigueur"
                                                                 :confirm="'Mettre en vigueur le régime ' . $regime->nom_affichage . ' ? Les montants prévus des salaires seront recalculés.'" />
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
