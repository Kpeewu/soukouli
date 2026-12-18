@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Mon emploi du temps
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Emploi du temps</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        <p class="font-size-sm text-muted">
            Toutes vos classes et tous vos cours, quel que soit le cycle ou le niveau, regroupés par jour.
        </p>

        <div class="row">
            @foreach ($jours as $jour)
                @php $seancesDuJour = $seancesParJour->get($jour, collect()); @endphp
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="block block-rounded h-100 mb-0">
                        <div class="block-header block-header-default">
                            <h3 class="block-title">{{ ucfirst($jour) }}</h3>
                        </div>
                        <div class="block-content">
                            @forelse ($seancesDuJour as $seance)
                                <div class="d-flex align-items-start mb-3">
                                    <div class="font-w600 text-primary mr-2" style="min-width: 95px;">
                                        {{ substr($seance->heure_debut, 0, 5) }}–{{ substr($seance->heure_fin, 0, 5) }}
                                    </div>
                                    <div>
                                        <div class="font-w600">{{ $seance->cours->matiere->intitule ?? $seance->cours->nom }}</div>
                                        <div class="font-size-sm text-muted">
                                            {{ $seance->cours->classe->nom ?? '' }}
                                            @if ($seance->cours->classe && $seance->cours->classe->promotion)
                                                ({{ $seance->cours->classe->promotion->libelleComplet }})
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted font-italic mb-0">Aucun cours ce jour-là.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
