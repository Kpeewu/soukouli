@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('view_evaluation_matieres', $promotion)" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        Liste des évaluations en {{ $matiere->intitule }} de {{ $promotion->libelleComplet }} du
                    {{ substr($trimestre->intitule, 0, 11) }}.
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Evaluation</li>
                        <li class="breadcrumb-item">{{ $promotion->libelleComplet }}</li>
                        <li class="breadcrumb-item">{{ $matiere->intitule }}</li>
                        <li class="breadcrumb-item"><a class="link-fx"
                                href="">{{ substr($trimestre->intitule, 0, 11) }}</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>




    <div class="content">

        <!---- Copiez collez (il s'agit des alertes pour le retour d'actions)----->

        @if ($notification = Session::get('notification'))
            @if ($notification['type'] === 'success')
                <div class="alert alert-success alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
            @if ($notification['type'] === 'success')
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
                <h3 class="block-title">Liste des evaluations de {{ $promotion->libelleComplet }} en {{ $matiere->intitule }}</h3>
                @if (auth()->user()->getSecretaireCycle())
                    <div class="block-options">
                        <form action="{{ route('evaluation.relancer-retards') }}" method="POST" class="d-inline"
                            onsubmit="return confirm('Relancer tous les professeurs du cycle ayant des notes à renseigner sur des évaluations passées ?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-alt-warning">
                                <i class="fa fa-bullhorn mr-1"></i> Relancer tous les professeurs en retard
                            </button>
                        </form>
                    </div>
                @endif
            </div>
            <div class="block-content">
                <p class="font-size-sm text-muted">
                    Voici la liste des devoirs et compositions en {{ $matiere->intitule }} au niveau de la
                    {{ $promotion->libelleComplet }}.
                </p>
                <div class="table-responsive">
                    <table class="table table-hover table-vcenter table-app js-dataTable-full-pagination">
                        <thead>
                            <tr>
                                <th>Examen</th>
                                <th class="text-center" style="width: 200px;">Type d'examen</th>
                                <th class="text-center" style="width: 200px;">Date de l'examen</th>
                                <th class="text-center" style="width: 175px;">Classe</th>
                                <th class="text-center">Voir détails</th>
                                @if(auth()->user()->getSecretaireCycle())
                                    <th class="text-center" data-orderable="false">Notes à renseigner</th>
                                @endif
                                @if(auth()->user()->getSecretaireCycle())
                                    <th class="text-center" style="width: 50px;" data-orderable="false">Suppression</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @if ($evaluations)
                                @foreach ($evaluations as $evaluation)
                                    <tr>
                                        <td>{{ $evaluation->intitule }}</td>
                                        <td class="text-center text-primary fw-bolder">{{ $evaluation->type }}</td>
                                        <td class="text-center">{{ $evaluation->date }}</td>
                                        <td class="text-center">{{ $evaluation->cours->classe->nom }}</td>
                                        <td class="text-center">
                                            <a class="btn btn-sm btn-alt-success"
                                                href="{{ route('evaluation.show', ['evaluation' => $evaluation, 'trimestre' => $trimestre, 'promotion' => $promotion]) }}"><i
                                                    class="si si-eye"></i> Détails</a>
                                        </td>
                                        @if(auth()->user()->getSecretaireCycle())
                                            @php($manquantes = $evaluation->notes->where('valeur', 0)->count())
                                            <td class="text-center">
                                                @if ($manquantes > 0)
                                                    <span class="badge badge-warning mr-1">{{ $manquantes }} manquante(s)</span>
                                                    <form action="{{ route('evaluation.relancer', $evaluation) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-alt-warning" title="Relancer le professeur">
                                                            <i class="fa fa-bullhorn"></i> Relancer
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="badge badge-success">Complètes</span>
                                                @endif
                                            </td>
                                        @endif
                                        @if(auth()->user()->canDeleteEvaluation($evaluation))
                                            <td class="text-center">
                                                <x-action-button :action="route('evaluation.destroy', $evaluation)"
                                                    confirm="Voulez vous supprimer l'évaluation ?" />
                                            </td>
                                        @elseif(auth()->user()->getSecretaireCycle())
                                            <td></td>
                                        @endif
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-center h4 p-3" colspan="7">Pas d'évaluations existantes !</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


    </div>

@endsection
