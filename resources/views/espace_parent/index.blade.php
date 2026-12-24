@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <h1 class="h3 my-2">
                Bonjour {{ auth()->user()->prenom }}
                <small class="d-block d-sm-inline-block mt-2 mt-sm-0 font-size-base font-w400 text-muted">Mes enfants</small>
            </h1>
        </div>
    </div>

    <div class="content">
        @include('espace_eleve._notification')

        <div class="row">
            @forelse ($resumes as $resume)
                @php $enfant = $resume['eleve']; @endphp
                <div class="col-md-6 col-xl-4">
                    <div class="block block-rounded">
                        <div class="block-content block-content-full d-flex align-items-center">
                            <div class="mr-3"><x-avatar :name="$enfant->nom . ' ' . $enfant->prenom" :src="$enfant->photoUrl()" /></div>
                            <div class="flex-fill">
                                <div class="font-w600">{{ $enfant->prenom }} {{ $enfant->nom }}</div>
                                <div class="font-size-sm text-muted">
                                    {{ $resume['classe']->nom ?? 'Aucune classe' }}
                                    @if ($resume['lien'])
                                        · vous êtes : {{ $resume['lien'] }}
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="block-content block-content-full bg-body-light font-size-sm">
                            @if ($resume['classe'])
                                Frais :
                                @if ($resume['soldeRestant'] > 0)
                                    <span class="text-danger font-w600">reste {{ number_format($resume['soldeRestant'], 0, ',', ' ') }} FCFA</span>
                                @else
                                    <span class="text-success font-w600">réglés</span>
                                @endif
                            @endif
                        </div>
                        <div class="block-content block-content-full">
                            <a href="{{ route('espace-parent.enfant', $enfant) }}" class="btn btn-sm btn-primary mb-1"><i class="fa fa-eye mr-1"></i> Voir</a>
                            <a href="{{ route('espace-parent.notes', $enfant) }}" class="btn btn-sm btn-alt-primary mb-1"><i class="si si-note mr-1"></i> Notes</a>
                            <a href="{{ route('espace-parent.emploi-du-temps', $enfant) }}" class="btn btn-sm btn-alt-primary mb-1"><i class="fa fa-calendar-alt mr-1"></i> Emploi du temps</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info">Aucun enfant n'est encore rattaché à votre compte. Contactez le secrétariat de l'établissement.</div>
                </div>
            @endforelse
        </div>
    </div>
@endsection
