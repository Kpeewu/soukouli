@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    <i class="fa fa-money-check-alt mr-2"></i>Gestion des salaires
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Salaires</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

        @if ($notification = Session::get('notification'))
            @if ($notification['type'] === 'success')
                <div class="alert alert-success alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
        @endif

        @if ($showCycleFilter)
            <div class="block block-rounded">
                <div class="block-content block-content-full">
                    <form method="GET" action="{{ route('salaires.index') }}" class="form-inline">
                        <label class="mr-2">Filtrer par cycle:</label>
                        <select name="cycle_id" class="form-control mr-2" onchange="this.form.submit()">
                            <option value="">Tous les cycles</option>
                            @foreach ($cycles as $c)
                                <option value="{{ $c->id }}" {{ $selectedCycleId == $c->id ? 'selected' : '' }}>
                                    {{ $c->nom }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Enseignants</h3>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Nom Prénom</th>
                                <th class="text-center" style="width: 160px;">Type</th>
                                <th class="text-center" style="width: 130px;">Heures/semaine</th>
                                <th class="text-center" style="width: 100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($professeurs as $professeur)
                                <tr>
                                    <td>{{ $professeur->nom }} {{ $professeur->prenom }}</td>
                                    <td class="text-center">
                                        @if ($professeur->type === 'vacataire')
                                            <span class="badge badge-secondary">Vacataire</span>
                                        @else
                                            <span class="badge badge-primary">Permanent</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ number_format($professeur->heures_hebdomadaires, 1, ',', ' ') }} h</td>
                                    <td class="text-center">
                                        <a href="{{ route('salaires.show', $professeur) }}" class="btn btn-sm btn-alt-secondary">
                                            <i class="fa fa-eye mr-1"></i>Détails
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center h4 p-3" colspan="4">Aucun enseignant</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Personnel</h3>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Nom Prénom</th>
                                <th class="text-center" style="width: 200px;">Rôle</th>
                                <th class="text-center" style="width: 100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($staff as $staffUser)
                                <tr>
                                    <td>{{ $staffUser->nom }} {{ $staffUser->prenom }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $staffUser->roleLabelAccorde() }}</span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('salaires.staff.show', $staffUser) }}" class="btn btn-sm btn-alt-secondary">
                                            <i class="fa fa-eye mr-1"></i>Détails
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center h4 p-3" colspan="3">Aucun membre du personnel</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
@endsection
