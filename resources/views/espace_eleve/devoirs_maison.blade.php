@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="$lien('index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        {{ ($espace ?? 'eleve') === 'parent' ? "Devoirs de maison de {$eleve->prenom}" : 'Mes devoirs de maison' }}
                        @if ($classe)
                            <small class="d-block d-sm-inline-block mt-2 mt-sm-0 font-size-base font-w400 text-muted">{{ $classe->nom }}</small>
                        @endif
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @include('espace_eleve._notification')

        @unless ($classe)
            <div class="alert alert-warning">{{ ($espace ?? 'eleve') === 'parent' ? "{$eleve->prenom} n'est inscrit(e)" : "Vous n'êtes inscrit(e)" }} dans aucune classe pour le moment.</div>
        @endunless

        @forelse ($aVenirParDate as $date => $devoirs)
            @php $jour = \Illuminate\Support\Carbon::parse($date); @endphp
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">
                        <i class="far fa-calendar mr-1 text-primary"></i>
                        À rendre le {{ $jour->translatedFormat('l d F Y') }}
                        @if ($jour->isToday())
                            <span class="badge badge-danger ml-1">Aujourd'hui</span>
                        @elseif ($jour->isTomorrow())
                            <span class="badge badge-warning ml-1">Demain</span>
                        @endif
                    </h3>
                </div>
                <div class="block-content pb-3">
                    @foreach ($devoirs as $devoir)
                        @include('espace_eleve._devoir_maison', ['devoir' => $devoir, 'complet' => true, 'avecDate' => false])
                    @endforeach
                </div>
            </div>
        @empty
            <div class="block block-rounded">
                <div class="block-content pb-3">
                    <p class="text-muted mb-0"><i class="fa fa-check mr-1 text-success"></i> Aucun devoir de maison à rendre pour le moment.</p>
                </div>
            </div>
        @endforelse

        @if ($passes->isNotEmpty())
            <details class="block block-rounded">
                <summary class="block-header block-header-default" style="cursor: pointer;">
                    <h3 class="block-title"><i class="fa fa-history mr-1 text-muted"></i> Échéances passées (30 derniers jours)</h3>
                </summary>
                <div class="block-content pb-3">
                    @foreach ($passes as $devoir)
                        @include('espace_eleve._devoir_maison', ['devoir' => $devoir])
                    @endforeach
                </div>
            </details>
        @endif
    </div>
@endsection
