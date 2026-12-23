@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Équipe enseignante {{ $cycle ? 'du ' . $cycle->nom : "de l'établissement" }}
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">{{ $schoolSettings['school_name'] ?? config('app.name') }}</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Enseignants</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>


    <div class="content">

        <!---- Copiez collez (il s'agit des alertes pour le retour d'actions)----->

        <x-identifiants-compte />

        @if ($notification = Session::get('notification'))
            @if ($notification['type'] === 'success')
                <div class="alert alert-success alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
            @if ($notification['type'] === 'warning')
                <div class="alert alert-warning alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
            @if ($notification['type'] === 'error')
                <div class="alert alert-danger alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
        @endif

        <!---- Copiez collez ----->

        <div class="block block-rounded">

            <div class="block-header">
                <h3 class="block-title">Équipe enseignante {{ $cycle ? 'du ' . $cycle->nom : "de l'établissement" }}</h3>
                @if($canRecruit)
                    <a href="{{ route('professeur.create') }}" class="btn btn-success">Recruter</a>
                @endif
            </div>

            @if($showCycleFilter)
                <div class="block-content pb-0">
                    <form method="GET" action="{{ route('professeur.index') }}" class="form-inline mb-3">
                        <label for="cycle_id" class="mr-2">Filtrer par cycle :</label>
                        <select name="cycle_id" id="cycle_id" class="form-control" style="width: 250px;"
                            onchange="this.form.submit()">
                            <option value="">Tous les cycles</option>
                            @foreach($cycles as $cycle)
                                <option value="{{ $cycle->id }}" @selected($selectedCycleId == $cycle->id)>
                                    {{ $cycle->nom }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @endif

            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-hover table-vcenter table-app js-dataTable-full-pagination">
                        <thead>
                            <tr>
                                <th style="width: 50px;">N°</th>
                                <th class="text-center">Nom Prénom</th>
                                <th class="text-center">Sexe</th>
                                <th class="text-center" style="width: 200px;">Contact</th>
                                <th class="text-center">Type</th>
                                <th class="text-center">Classe tutorée</th>
                                @if($canManageProfesseur)
                                    <th class="text-center" style="width: 200px;" data-orderable="false">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @if ($professeurs)
                                @php
                                    $i = 1;
                                @endphp
                                @foreach ($professeurs as $professeur)
                                    <tr>
                                        <td class="text-center text-muted">{{ $i++ }}
                                        </td>
                                        <td class="text-center">
                                            {{ $professeur->nom }} {{ $professeur->prenom }}
                                        </td>
                                        <td class="text-center">{{ $professeur->sexe }}
                                            </td>
                                        <td class="text-center">{{ $professeur->contact ?: '—' }}</td>
                                        <td class="text-center">
                                            @if ($professeur->type === 'vacataire')
                                                <span class="badge badge-secondary">Vacataire</span>
                                                @if ($professeur->disponibilite_non_configuree)
                                                    <span class="badge badge-danger" title="Aucune disponibilité déclarée">
                                                        <i class="fa fa-exclamation-triangle"></i> Disponibilité non configurée
                                                    </span>
                                                @endif
                                                <div class="text-muted font-size-sm">{{ number_format($professeur->heures_hebdomadaires, 1, ',', ' ') }} h/semaine</div>
                                            @else
                                                <span class="badge badge-primary">Permanent</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($professeur->classes)
                                                @foreach ($promotions as $promotion)
                                                    @foreach ($promotion->classes as $classe)
                                                        @foreach ($professeur->classes as $prof_classe)
                                                            @if ($prof_classe->id === $classe->id)
                                                                <span
                                                                    class="badge badge-primary"
                                                                    >{{ $prof_classe->nom }}</span
                                                                >
                                                            @endif
                                                        @endforeach
                                                    @endforeach
                                                @endforeach
                                            @else
                                                Pas de classe
                                            @endif
                                        </td>
                                        @if($canManageProfesseur)
                                            <td class="text-center">
                                                <div class="row-actions">
                                                    <x-action-link :href="route('professeur.edit', $professeur)" />
                                                    <x-action-button :action="route('professeur.destroy', $professeur)"
                                                        confirm="Voulez vous supprimer le professeur ?" />
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-center h4 p-3" colspan="6">Pas d'enseignants</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

        </div>


    </div>
@endsection
