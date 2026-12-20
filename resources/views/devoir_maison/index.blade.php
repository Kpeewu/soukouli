@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">Mes devoirs de maison</h1>
                <a href="{{ route('devoir_maison.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus mr-1"></i> Nouveau devoir de maison
                </a>
            </div>
        </div>
    </div>

    <div class="content">
        @include('espace_eleve._notification')

        @foreach ([['titre' => 'À rendre', 'icone' => 'fa-hourglass-half', 'devoirs' => $aVenir, 'vide' => 'Aucun devoir de maison à venir.'],
                   ['titre' => 'Échéance passée', 'icone' => 'fa-history', 'devoirs' => $passes, 'vide' => 'Aucun devoir passé.']] as $section)
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">
                        <i class="fa {{ $section['icone'] }} mr-1 text-primary"></i> {{ $section['titre'] }}
                        <span class="badge badge-secondary ml-1">{{ $section['devoirs']->count() }}</span>
                    </h3>
                </div>
                <div class="block-content pb-3">
                    @if ($section['devoirs']->isEmpty())
                        <p class="text-muted">{{ $section['vide'] }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover table-vcenter table-app">
                                <thead>
                                    <tr>
                                        <th style="width: 160px;">Date de rendu</th>
                                        <th>Classe</th>
                                        <th>Matière</th>
                                        <th>Titre</th>
                                        <th class="text-right" style="width: 120px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($section['devoirs'] as $devoir)
                                        <tr>
                                            <td>
                                                {{ ucfirst($devoir->date_limite->translatedFormat('D d/m/Y')) }}
                                                @if ($devoir->echeance_proche)
                                                    <span class="badge badge-{{ $devoir->date_limite->isToday() ? 'danger' : 'warning' }} ml-1">{{ $devoir->echeance_proche }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $devoir->cours->classe->nom ?? '—' }}</td>
                                            <td>{{ $devoir->cours->matiere->intitule ?? $devoir->cours->nom }}</td>
                                            <td>
                                                <span class="font-w600">{{ $devoir->titre }}</span>
                                                @if ($devoir->aUnFichier())
                                                    <a href="{{ route('devoir_maison.fichier', $devoir) }}" class="ml-1" title="{{ $devoir->fichier_nom }}">
                                                        <i class="fa fa-paperclip"></i>
                                                    </a>
                                                @endif
                                                <div class="font-size-sm text-muted">{{ \Illuminate\Support\Str::limit($devoir->consignes, 90) }}</div>
                                            </td>
                                            <td class="text-right text-nowrap">
                                                <a href="{{ route('devoir_maison.edit', $devoir) }}" class="btn btn-sm btn-alt-primary" title="Modifier">
                                                    <i class="fa fa-pencil-alt"></i>
                                                </a>
                                                <form action="{{ route('devoir_maison.destroy', $devoir) }}" method="post" class="d-inline"
                                                    onsubmit="return confirm('Supprimer ce devoir de maison ?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-alt-danger" title="Supprimer">
                                                        <i class="fa fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection
