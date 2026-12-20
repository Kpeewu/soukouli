@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('cours.overview')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        Cours enseignés en {{ $classe->nom }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Cours</li>
                        <li class="breadcrumb-item">{{ $classe->promotion->libelleComplet }}</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">{{ $classe->nom }}</a></li>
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
                <h3 class="block-title">Liste des cours</h3>
            </div>
            <div class="block-content">
                <p class="font-size-sm text-muted">
                    {{-- Voici la liste des devoirs et compositions en {{ $matiere->intitule }} au niveau de la
                    {{ $promotion->nom }}eme. --}}
                </p>
                <div class="table-responsive">
                    <table class="table table-hover table-vcenter table-app js-dataTable-full-pagination">
                        <thead>
                            <tr>
                                <th style="width: 200px;">Libellé</th>
                                <th class="text-center" style="width: 200px;">Professeur</th>
                                <th class="text-center" style="width: 200px;">Coefficient</th>
                                <th class="text-center" style="width: 150px;">Heures/semaine</th>
                                @if($canManage)
                                    <th class="text-center" style="width: 200px;" data-orderable="false">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @if ($cours)
                                @foreach ($cours as $cour)
                                    <tr @if(!$cour->professeur)class="table-warning"@endif>
                                        <td>{{ $cour->nom }}</td>
                                        <td class="text-center text-primary" style="font-weight: 500;">@if($cour->professeur){{ $cour->professeur->nom }} {{ $cour->professeur->prenom }}@else Pas de professeur @endif</td>
                                        <td class="text-center">{{ $cour->coefficient }}</td>
                                        <td class="text-center">{{ number_format($cour->heures_semaine, 1) }} h</td>
                                        @if($canManage)
                                            <td class="text-center">
                                                <a class="btn btn-sm btn-alt-success"
                                                    href="{{ route('cours.show', $cour) }}"><i
                                                        class="si si-eye"></i> Détails</a>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-center h4 p-3" colspan="5">Pas de cours dans cette classe !</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
