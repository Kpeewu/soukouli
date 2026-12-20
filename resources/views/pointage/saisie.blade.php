@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('pointage.index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        <i class="fa fa-clipboard-check mr-2"></i>Pointage — {{ trim($professeur->nom . ' ' . $professeur->prenom) }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item"><a href="{{ route('pointage.index') }}">Pointage</a></li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Saisie</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'success' ? 'success' : ($notification['type'] === 'danger' ? 'danger' : 'warning') }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        {{-- Navigation semaine --}}
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('pointage.saisie', ['professeur' => $professeur, 'semaine' => $lundi->copy()->subWeek()->toDateString()]) }}"
                       class="btn btn-alt-secondary">
                        <i class="fa fa-arrow-left mr-1"></i>Semaine précédente
                    </a>
                    <h4 class="mb-0">
                        Semaine du {{ $lundi->translatedFormat('d F') }} au {{ $samedi->translatedFormat('d F Y') }}
                    </h4>
                    @if ($lundi->copy()->addWeek()->startOfWeek()->lte(now()->startOfWeek()))
                        <a href="{{ route('pointage.saisie', ['professeur' => $professeur, 'semaine' => $lundi->copy()->addWeek()->toDateString()]) }}"
                           class="btn btn-alt-secondary">
                            Semaine suivante<i class="fa fa-arrow-right ml-1"></i>
                        </a>
                    @else
                        <span></span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Formulaire de pointage --}}
        @if ($canEdit)
            <form method="POST" action="{{ route('pointage.store', $professeur) }}">
                @csrf
                <input type="hidden" name="semaine_lundi" value="{{ $lundi->toDateString() }}">
        @endif

        @php $aDesSeances = false; @endphp

        @foreach ($semaine as $jour => $donnees)
            @php
                $dateDuJour = $donnees['date'];
                $seancesDuJour = $donnees['seances'];
                $estFutur = $dateDuJour->isAfter(today());
            @endphp

            @if ($seancesDuJour->isNotEmpty())
                @php $aDesSeances = true; @endphp
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">
                            <i class="fa fa-calendar-day mr-1"></i>
                            {{ ucfirst($jour) }} {{ $dateDuJour->translatedFormat('d F Y') }}
                            @if ($estFutur)
                                <span class="badge badge-secondary ml-2">À venir</span>
                            @endif
                        </h3>
                    </div>
                    <div class="block-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-vcenter mb-0 table-app-grid">
                                <thead>
                                    <tr>
                                        <th style="width: 140px;">Horaire</th>
                                        <th>Matière</th>
                                        <th>Classe</th>
                                        <th class="text-center" style="width: 80px;">Durée</th>
                                        <th class="text-center" style="width: 240px;">Statut</th>
                                        <th style="width: 200px;">Commentaire</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($seancesDuJour as $seance)
                                        @php
                                            $pointage = $seance->pointage_existant;
                                            $statutActuel = $pointage?->statut;
                                            $commentaireActuel = $pointage?->commentaire;
                                            $estValide = $pointage?->valide ?? false;
                                        @endphp
                                        <tr>
                                            <td>{{ substr($seance->heure_debut, 0, 5) }} – {{ substr($seance->heure_fin, 0, 5) }}</td>
                                            <td>{{ $seance->cours->matiere->nom ?? '—' }}</td>
                                            <td>{{ $seance->cours->classe->nom ?? '—' }}</td>
                                            <td class="text-center">
                                                @php
                                                    $debut = explode(':', $seance->heure_debut);
                                                    $fin = explode(':', $seance->heure_fin);
                                                    $minutes = ((int)$fin[0] * 60 + (int)$fin[1]) - ((int)$debut[0] * 60 + (int)$debut[1]);
                                                    $heures = $minutes / 60;
                                                @endphp
                                                {{ number_format($heures, 1) }}h
                                            </td>
                                            <td class="text-center">
                                                @if ($estFutur)
                                                    <span class="text-muted">—</span>
                                                @elseif ($canEdit && !$estValide)
                                                    <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                                        <label class="btn btn-sm {{ $statutActuel === 'present' ? 'btn-success active' : 'btn-outline-success' }}">
                                                            <input type="radio"
                                                                   name="pointages[{{ $seance->id }}][statut]"
                                                                   value="present"
                                                                   {{ $statutActuel === 'present' ? 'checked' : '' }}>
                                                            <i class="fa fa-check mr-1"></i>Présent
                                                        </label>
                                                        <label class="btn btn-sm {{ $statutActuel === 'absent' ? 'btn-danger active' : 'btn-outline-danger' }}">
                                                            <input type="radio"
                                                                   name="pointages[{{ $seance->id }}][statut]"
                                                                   value="absent"
                                                                   {{ $statutActuel === 'absent' ? 'checked' : '' }}>
                                                            <i class="fa fa-times mr-1"></i>Absent
                                                        </label>
                                                    </div>
                                                @elseif ($pointage)
                                                    @if ($statutActuel === 'present')
                                                        <span class="badge badge-success"><i class="fa fa-check mr-1"></i>Présent</span>
                                                    @else
                                                        <span class="badge badge-danger"><i class="fa fa-times mr-1"></i>Absent</span>
                                                    @endif
                                                    @if ($estValide)
                                                        <span class="badge badge-info ml-1"><i class="fa fa-shield-alt mr-1"></i>Validé</span>
                                                    @else
                                                        <span class="badge badge-warning ml-1">En attente</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Non pointé</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($canEdit && !$estFutur && !$estValide)
                                                    <input type="text"
                                                           name="pointages[{{ $seance->id }}][commentaire]"
                                                           class="form-control form-control-sm"
                                                           placeholder="Motif..."
                                                           value="{{ old("pointages.{$seance->id}.commentaire", $commentaireActuel) }}">
                                                @elseif ($commentaireActuel)
                                                    <small class="text-muted">{{ $commentaireActuel }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach

        @if (!$aDesSeances)
            <div class="block block-rounded">
                <div class="block-content text-center py-5">
                    <p class="text-muted h4">Aucune séance programmée cette semaine pour cet enseignant.</p>
                </div>
            </div>
        @endif

        @if ($canEdit && $aDesSeances)
                <div class="block block-rounded">
                    <div class="block-content block-content-full text-center">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fa fa-save mr-2"></i>Enregistrer le pointage
                        </button>
                    </div>
                </div>
            </form>
        @elseif ($canEdit)
            </form>
        @endif

        {{-- Pointages en attente de validation --}}
        @if ($canValidate && $pointagesEnAttente->isNotEmpty())
            <div class="block block-rounded">
                <div class="block-header block-header-default bg-warning-light">
                    <h3 class="block-title">
                        <i class="fa fa-exclamation-triangle mr-1"></i>
                        Pointages en attente de validation ({{ $pointagesEnAttente->count() }})
                    </h3>
                </div>
                <div class="block-content">
                    <form method="POST" action="{{ route('pointage.valider', $professeur) }}">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-bordered table-vcenter mb-3 table-app-grid">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 40px;">
                                            <input type="checkbox" id="select-all-pointages" checked>
                                        </th>
                                        <th>Date</th>
                                        <th>Horaire</th>
                                        <th>Matière</th>
                                        <th>Classe</th>
                                        <th class="text-center">Statut</th>
                                        <th>Commentaire</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pointagesEnAttente as $p)
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" name="pointage_ids[]" value="{{ $p->id }}" class="pointage-checkbox" checked>
                                            </td>
                                            <td>{{ $p->date->translatedFormat('D d/m/Y') }}</td>
                                            <td>{{ substr($p->seance->heure_debut, 0, 5) }} – {{ substr($p->seance->heure_fin, 0, 5) }}</td>
                                            <td>{{ $p->seance->cours->matiere->nom ?? '—' }}</td>
                                            <td>{{ $p->seance->cours->classe->nom ?? '—' }}</td>
                                            <td class="text-center">
                                                @if ($p->statut === 'present')
                                                    <span class="badge badge-success">Présent</span>
                                                @else
                                                    <span class="badge badge-danger">Absent</span>
                                                @endif
                                            </td>
                                            <td><small>{{ $p->commentaire }}</small></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mb-3">
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-check-double mr-1"></i>Valider les pointages sélectionnés
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Lien vers le bilan --}}
        <div class="text-center mb-4">
            <a href="{{ route('pointage.bilan', $professeur) }}" class="btn btn-alt-secondary">
                <i class="fa fa-chart-bar mr-1"></i>Voir le bilan mensuel
            </a>
            @if (!$estSonPropreProfil)
                <a href="{{ route('pointage.index') }}" class="btn btn-alt-secondary ml-2">
                    <i class="fa fa-arrow-left mr-1"></i>Retour à la liste
                </a>
            @endif
        </div>

    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var selectAll = document.getElementById('select-all-pointages');
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                document.querySelectorAll('.pointage-checkbox').forEach(function (cb) {
                    cb.checked = selectAll.checked;
                });
            });
        }
    });
</script>
@endpush
