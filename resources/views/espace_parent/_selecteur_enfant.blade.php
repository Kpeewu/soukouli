{{-- Sélecteur d'enfant de l'espace parent (affiché s'il a plusieurs enfants) --}}
@php $enfantsParent = auth()->user()->enfants()->orderBy('prenom')->get(); @endphp
@if ($enfantsParent->count() > 1)
    <div class="dropdown mt-2 mt-sm-0">
        <button type="button" class="btn btn-sm btn-alt-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-exchange-alt mr-1"></i> Changer d'enfant
        </button>
        <div class="dropdown-menu dropdown-menu-right">
            @foreach ($enfantsParent as $enfantParent)
                <a class="dropdown-item {{ $enfantParent->id === $eleve->id ? 'active' : '' }}" href="{{ route('espace-parent.enfant', $enfantParent) }}">
                    {{ $enfantParent->prenom }} {{ $enfantParent->nom }}
                </a>
            @endforeach
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="{{ route('espace-parent.index') }}"><i class="fa fa-users mr-1"></i> Tous mes enfants</a>
        </div>
    </div>
@endif
