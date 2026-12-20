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
                $('#users-table').DataTable({
                    serverSide: true,
                    processing: true,
                    ajax: '{{ route('users.data') }}',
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
                        zeroRecords: 'Aucun utilisateur',
                        emptyTable: 'Aucun utilisateur',
                    },
                });
            });
        });
    </script>
@endsection
