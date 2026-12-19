@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    <i class="fa fa-clipboard-check mr-2"></i>Pointage des vacataires
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Pointage</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Vue d'ensemble</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'success' ? 'success' : 'danger' }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        @if ($showCycleFilter)
            <div class="block block-rounded">
                <div class="block-content block-content-full">
                    <form method="GET" action="{{ route('pointage.index') }}" class="form-inline">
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
                <h3 class="block-title">Mois en cours — {{ $mois->translatedFormat('F Y') }}</h3>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Nom Prénom</th>
                                <th class="text-center" style="width: 130px;">Heures / sem.</th>
                                <th class="text-center" style="width: 150px;">Heures validées</th>
                                <th class="text-center" style="width: 150px;">En attente</th>
                                <th class="text-center" style="width: 160px;">Salaire calculé</th>
                                <th class="text-center" style="width: 200px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lignes as $ligne)
                                <tr>
                                    <td>{{ trim($ligne['professeur']->nom . ' ' . $ligne['professeur']->prenom) }}</td>
                                    <td class="text-center">{{ number_format($ligne['heures_hebdo'], 1) }}h</td>
                                    <td class="text-center">
                                        @if ($ligne['heures_validees'] > 0)
                                            <span class="badge badge-success">{{ number_format($ligne['heures_validees'], 1) }}h</span>
                                        @else
                                            <span class="text-muted">0h</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($ligne['nb_en_attente'] > 0)
                                            <span class="badge badge-warning">{{ number_format($ligne['heures_en_attente'], 1) }}h ({{ $ligne['nb_en_attente'] }})</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center font-w600">
                                        @if ($ligne['salaire_calcule'] > 0)
                                            {{ number_format($ligne['salaire_calcule'], 0, ',', ' ') }} FCFA
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($canEdit)
                                            <a href="{{ route('pointage.saisie', $ligne['professeur']) }}" class="btn btn-sm btn-alt-primary">
                                                <i class="fa fa-edit mr-1"></i>Saisir
                                            </a>
                                        @endif
                                        <a href="{{ route('pointage.bilan', $ligne['professeur']) }}" class="btn btn-sm btn-alt-secondary">
                                            <i class="fa fa-chart-bar mr-1"></i>Bilan
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center h4 p-3" colspan="6">Aucun enseignant vacataire</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
@endsection
