@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    @if (($espace ?? 'eleve') === 'parent')
                        Notes de {{ $eleve->prenom }}
                    @else
                        Mes notes
                    @endif
                    @if ($classe)
                        <small class="d-block d-sm-inline-block mt-2 mt-sm-0 font-size-base font-w400 text-muted">{{ $classe->nom }}</small>
                    @endif
                </h1>
            </div>
        </div>
    </div>

    <div class="content">
        @php
            $libellesTypes = ['devoir' => 'Devoir', 'interrogation' => 'Interrogation', 'composition' => 'Composition'];
            $couleursTypes = ['devoir' => 'primary', 'interrogation' => 'info', 'composition' => 'warning'];
        @endphp

        @forelse ($trimestres as $trimestre)
            @php $matieres = $notesParTrimestre->get($trimestre->id, collect()); @endphp
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">{{ substr($trimestre->intitule, 0, 11) }}</h3>
                </div>
                <div class="block-content pb-3">
                    @if ($matieres->isEmpty())
                        <p class="text-muted">Aucune note pour le moment.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover table-vcenter table-app">
                                <thead>
                                    <tr>
                                        <th>Matière</th>
                                        <th>Évaluation</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th class="text-right">Note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($matieres as $matiere => $notes)
                                        @foreach ($notes as $note)
                                            @php $evaluation = $note->evaluation; @endphp
                                            <tr>
                                                @if ($loop->first)
                                                    <td class="font-w600" rowspan="{{ $notes->count() }}">{{ $matiere }}</td>
                                                @endif
                                                <td>{{ $evaluation->intitule }}</td>
                                                <td>
                                                    <span class="badge badge-{{ $couleursTypes[$evaluation->type] ?? 'secondary' }}">
                                                        {{ $libellesTypes[$evaluation->type] ?? ucfirst($evaluation->type) }}
                                                    </span>
                                                </td>
                                                <td>{{ $evaluation->date ? \Carbon\Carbon::parse($evaluation->date)->format('d/m/Y') : '—' }}</td>
                                                <td class="text-right font-w600">
                                                    @if ($note->valeur === null)
                                                        <span class="text-muted">—</span>
                                                    @else
                                                        {{ rtrim(rtrim(number_format($note->valeur, 2, ',', ''), '0'), ',') }}
                                                        <span class="text-muted font-w400">/ {{ rtrim(rtrim(number_format($evaluation->note_maximale, 2, ',', ''), '0'), ',') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="alert alert-info">Aucune note disponible pour le moment.</div>
        @endforelse
    </div>
@endsection
