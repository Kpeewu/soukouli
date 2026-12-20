{{-- Un devoir de maison côté élève. Paramètres : $devoir, $complet (consignes entières ou repliables), $avecDate --}}
@php
    $complet = $complet ?? false;
    $avecDate = $avecDate ?? true;
    $matiere = $devoir->cours->matiere->intitule ?? $devoir->cours->nom;
    $long = \Illuminate\Support\Str::length($devoir->consignes) > 160;
@endphp
<div class="py-2 {{ $loop->last ?? true ? '' : 'border-bottom' }}">
    <div class="d-flex flex-wrap align-items-center">
        <span class="badge badge-primary mr-2">{{ $matiere }}</span>
        <span class="font-w600 mr-2">{{ $devoir->titre }}</span>
        @if ($avecDate)
            <span class="font-size-sm text-muted mr-2">
                <i class="far fa-calendar mr-1"></i>pour le {{ $devoir->date_limite->translatedFormat('l d F') }}
            </span>
        @endif
        @if ($devoir->echeance_proche)
            <span class="badge badge-{{ $devoir->date_limite->isToday() ? 'danger' : 'warning' }}">{{ $devoir->echeance_proche }}</span>
        @endif
    </div>
    @if ($complet || !$long)
        <div class="mt-1" style="white-space: pre-line;">{{ $devoir->consignes }}</div>
    @else
        <details class="mt-1">
            <summary class="text-muted" style="cursor: pointer;">{{ \Illuminate\Support\Str::limit($devoir->consignes, 160) }}</summary>
            <div class="mt-1" style="white-space: pre-line;">{{ $devoir->consignes }}</div>
        </details>
    @endif
    <div class="font-size-sm mt-1">
        @if ($devoir->cours->professeur)
            <span class="text-muted mr-3"><i class="fa fa-user mr-1"></i>{{ $devoir->cours->professeur->nom }} {{ $devoir->cours->professeur->prenom }}</span>
        @endif
        @if ($devoir->aUnFichier())
            <a href="{{ route('espace-eleve.devoir-fichier', $devoir) }}"><i class="fa fa-paperclip mr-1"></i>{{ $devoir->fichier_nom }}</a>
        @endif
    </div>
</div>
