@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">Gestion des Utilisateurs</h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Administration</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Utilisateurs</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">Liste des Utilisateurs</h3>
                @can('create', App\Models\User::class)
                    <a href="{{ route('users.create') }}" class="btn btn-success">Ajouter un utilisateur</a>
                @endcan
            </div>

            <div class="block-content">
                <div class="row mb-2">
                    <div class="col-sm-6 col-lg-3 mb-2">
                        <label for="filtre-role" class="font-size-sm text-muted mb-1">Rôle</label>
                        <select id="filtre-role" class="form-control form-control-sm">
                            <option value="">Tous les rôles</option>
                            @foreach ($filtresRole as $valeur => $libelle)
                                <option value="{{ $valeur }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3 mb-2">
                        <label for="filtre-cycle" class="font-size-sm text-muted mb-1">Cycle</label>
                        <select id="filtre-cycle" class="form-control form-control-sm">
                            <option value="">Tous les cycles</option>
                            <option value="general">Général (direction générale)</option>
                            @foreach ($cycles as $cycle)
                                <option value="{{ strtolower($cycle->code) }}">{{ $cycle->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 mb-2 d-flex align-items-end">
                        <button type="button" id="filtres-reset" class="btn btn-sm btn-alt-secondary d-none">
                            <i class="fa fa-times mr-1"></i> Réinitialiser les filtres
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    {{-- Pas de classe js-dataTable-* : ce tableau est initialise plus bas en mode serverSide --}}
                    <table class="table table-hover table-vcenter table-app" id="users-table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 80px;">N°</th>
                                <th class="text-center">Nom et prénom</th>
                                <th class="text-center">Identifiant</th>
                                <th class="text-center">Rôle</th>
                                <th class="text-center" style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // jQuery est charge apres ce bloc (voir layouts/app.blade.php) : on attend le DOM,
        // puis jQuery(), qui passe apres l'init du theme (langue et classes par defaut).
        document.addEventListener('DOMContentLoaded', function () {
            jQuery(function ($) {
                var table = $('#users-table').DataTable({
                    serverSide: true,
                    processing: true,
                    ajax: {
                        url: '{{ route('users.data') }}',
                        data: function (d) {
                            d.role = $('#filtre-role').val();
                            d.cycle = $('#filtre-cycle').val();
                        },
                    },
                    pagingType: 'full_numbers',
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                    autoWidth: false,
                    searchDelay: 400,
                    order: [[1, 'asc']],
                    columnDefs: [
                        { targets: 0, orderable: false, className: 'text-center text-muted' },
                        { targets: [1, 2, 3], className: 'text-center' },
                        { targets: 4, orderable: false, className: 'text-center' },
                    ],
                    language: {
                        processing: 'Chargement…',
                        search: 'Rechercher :',
                        searchPlaceholder: 'Nom, identifiant, rôle…',
                        lengthMenu: '_MENU_',
                        info: 'Page _PAGE_ sur _PAGES_ — _TOTAL_ utilisateur(s)',
                        infoEmpty: 'Aucun utilisateur',
                        infoFiltered: '(filtrés sur _MAX_ au total)',
                        zeroRecords: 'Aucun utilisateur ne correspond',
                        emptyTable: 'Aucun utilisateur',
                    },
                });

                $('#filtre-role, #filtre-cycle').on('change', function () {
                    var actif = $('#filtre-role').val() || $('#filtre-cycle').val();
                    $('#filtres-reset').toggleClass('d-none', !actif);
                    table.ajax.reload();
                });
                $('#filtres-reset').on('click', function () {
                    $('#filtre-role, #filtre-cycle').val('');
                    $(this).addClass('d-none');
                    table.ajax.reload();
                });
            });
        });
    </script>
@endsection
