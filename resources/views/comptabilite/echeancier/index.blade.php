@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    <i class="fa fa-calendar-check mr-2"></i>Échéancier des salaires
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Échéancier</a></li>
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
                    <form method="GET" action="{{ route('echeancier.index') }}" class="form-inline">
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
                <h3 class="block-title">Enseignants — {{ $mois->translatedFormat('F Y') }}</h3>
            </div>
            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-sm-6 col-md-4">
                        <input type="text" id="recherche-enseignant" class="form-control"
                               placeholder="Rechercher par nom ou prénom...">
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <select id="filtre-type-enseignant" class="form-control">
                            <option value="">Tous les types</option>
                            <option value="Permanent">Permanent</option>
                            <option value="Vacataire">Vacataire</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="table-enseignants" class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Nom Prénom</th>
                                <th class="text-center" style="width: 160px;">Type</th>
                                <th class="text-center" style="width: 160px;">Montant prévu</th>
                                <th class="text-center" style="width: 160px;">Payé ce mois</th>
                                <th class="text-center" style="width: 160px;">Statut</th>
                                <th class="text-center" style="width: 120px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lignesEnseignants as $ligne)
                                <tr>
                                    <td>{{ $ligne['label'] }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $ligne['type'] === 'Vacataire' ? 'badge-secondary' : 'badge-primary' }}">{{ $ligne['type'] }}</span>
                                    </td>
                                    <td class="text-center">{{ number_format($ligne['montant_prevu'], 0, ',', ' ') }} FCFA</td>
                                    <td class="text-center">{{ number_format($ligne['total_paye'], 0, ',', ' ') }} FCFA</td>
                                    <td class="text-center">
                                        @include('comptabilite.echeancier._statut-badge', ['statut' => $ligne['statut']])
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ $ligne['route'] }}" class="btn btn-sm btn-alt-secondary">
                                            <i class="fa fa-calendar-alt mr-1"></i>Échéancier
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center h4 p-3" colspan="6">Aucun enseignant</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Personnel de l'établissement — {{ $mois->translatedFormat('F Y') }}</h3>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Nom Prénom</th>
                                <th class="text-center" style="width: 160px;">Rôle</th>
                                <th class="text-center" style="width: 160px;">Montant prévu</th>
                                <th class="text-center" style="width: 160px;">Payé ce mois</th>
                                <th class="text-center" style="width: 160px;">Statut</th>
                                <th class="text-center" style="width: 120px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lignesPersonnel as $ligne)
                                <tr>
                                    <td>{{ $ligne['label'] }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $ligne['type'] }}</span>
                                    </td>
                                    <td class="text-center">{{ number_format($ligne['montant_prevu'], 0, ',', ' ') }} FCFA</td>
                                    <td class="text-center">{{ number_format($ligne['total_paye'], 0, ',', ' ') }} FCFA</td>
                                    <td class="text-center">
                                        @include('comptabilite.echeancier._statut-badge', ['statut' => $ligne['statut']])
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ $ligne['route'] }}" class="btn btn-sm btn-alt-secondary">
                                            <i class="fa fa-calendar-alt mr-1"></i>Échéancier
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center h4 p-3" colspan="6">Aucun membre du personnel</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var table = jQuery('#table-enseignants').DataTable({
                pagingType: 'full_numbers',
                pageLength: 10,
                lengthMenu: [[5, 10, 15, 20, -1], [5, 10, 15, 20, 'Tous']],
                autoWidth: false,
                order: [[0, 'asc']],
                columnDefs: [{ orderable: false, targets: -1 }],
                dom: "<'row'<'col-sm-12 col-md-6'l>>" +
                     "<'row'<'col-sm-12't>>" +
                     "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                language: {
                    lengthMenu: '_MENU_',
                    info: 'Affichage de _START_ à _END_ sur _TOTAL_ enseignants',
                    infoEmpty: 'Aucun enseignant',
                    infoFiltered: '(filtré sur _MAX_ enseignants)',
                    zeroRecords: 'Aucun enseignant ne correspond à votre recherche',
                    paginate: {
                        first: '<i class="fa fa-angle-double-left"></i>',
                        previous: '<i class="fa fa-angle-left"></i>',
                        next: '<i class="fa fa-angle-right"></i>',
                        last: '<i class="fa fa-angle-double-right"></i>',
                    },
                },
            });

            jQuery('#recherche-enseignant').on('keyup', function () {
                table.column(0).search(this.value).draw();
            });

            jQuery('#filtre-type-enseignant').on('change', function () {
                var valeur = this.value;
                table.column(1).search(valeur ? '^' + jQuery.fn.dataTable.util.escapeRegex(valeur) + '$' : '', true, false).draw();
            });
        });
    </script>
@endsection
