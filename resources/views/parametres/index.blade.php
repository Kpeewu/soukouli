@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('dashboard')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        <i class="fa fa-sliders-h mr-2"></i>Mes paramètres
                    </h1>
                </div>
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

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="mb-0">{{ $errors->first() }}</p>
            </div>
        @endif

        <ul class="nav nav-pills mb-3" id="parametres-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" href="#tab-preferences-notifications" data-toggle="tab" role="tab">
                    <i class="fa fa-bell mr-1"></i> Notifications
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane active" id="tab-preferences-notifications" role="tabpanel">
                <form action="{{ route('parametres.notifications.update') }}" method="POST" id="form-preferences-notifications">
                    @csrf
                    @method('PUT')

                    <p class="text-muted mb-3">
                        Choisissez les notifications que vous souhaitez recevoir dans l'application.
                        Les notifications liées à la sécurité de votre compte restent toujours actives.
                    </p>

                    <div class="row">
                        @forelse ($categories as $cle => $categorie)
                            <div class="col-lg-6">
                                <div class="block block-rounded categorie-notifications" data-categorie="{{ $cle }}">
                                    <div class="block-header block-header-default">
                                        <h3 class="block-title">
                                            <i class="fa {{ $categorie['icone'] }} mr-2"></i>{{ $categorie['label'] }}
                                        </h3>
                                        <div class="block-options">
                                            @if ($categorie['verrouillee'])
                                                <span class="badge badge-secondary"><i class="fa fa-lock mr-1"></i> Toujours actives</span>
                                            @else
                                                <div class="custom-control custom-switch" title="Tout activer ou désactiver">
                                                    <input type="checkbox" class="custom-control-input bascule-categorie"
                                                           id="bascule-{{ $cle }}">
                                                    <label class="custom-control-label font-size-sm" for="bascule-{{ $cle }}">Tout</label>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="block-content pb-2">
                                        @foreach ($categorie['types'] as $code => $type)
                                            @php
                                                $id = 'notif-' . str_replace('.', '-', $code);
                                                $verrouille = $categorie['verrouillee'];
                                                $actif = $verrouille || !in_array($code, $desactivees, true);
                                            @endphp
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <label for="{{ $id }}" class="mb-0 mr-3" style="cursor: {{ $verrouille ? 'default' : 'pointer' }};">
                                                    <span class="font-w600 d-block">
                                                        {{ $type['label'] }}
                                                        @if ($verrouille)
                                                            <i class="fa fa-lock text-muted ml-1" title="Toujours active"></i>
                                                        @endif
                                                    </span>
                                                    <small class="text-muted">{{ $type['description'] }}</small>
                                                </label>
                                                <div class="custom-control custom-switch flex-shrink-0">
                                                    <input type="checkbox" class="custom-control-input type-notification"
                                                           id="{{ $id }}"
                                                           @unless ($verrouille) name="actives[]" @endunless
                                                           value="{{ $code }}"
                                                           @checked($actif)
                                                           @disabled($verrouille)>
                                                    <label class="custom-control-label" for="{{ $id }}">
                                                        <span class="sr-only">{{ $type['label'] }}</span>
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="alert alert-info">Aucune notification n'est paramétrable pour votre compte.</div>
                            </div>
                        @endforelse
                    </div>

                    @if (!empty($categories))
                        <div class="block block-rounded">
                            <div class="block-content block-content-full text-right">
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save mr-1"></i> Enregistrer mes préférences
                                </button>
                            </div>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Interrupteur « Tout » d'une catégorie : coché si tous les types modifiables le sont.
            document.querySelectorAll('.categorie-notifications').forEach(function (bloc) {
                const bascule = bloc.querySelector('.bascule-categorie');
                if (!bascule) {
                    return;
                }
                const types = bloc.querySelectorAll('.type-notification:not(:disabled)');

                const synchroniser = function () {
                    const coches = Array.from(types).filter(function (t) { return t.checked; }).length;
                    bascule.checked = coches === types.length;
                    bascule.indeterminate = coches > 0 && coches < types.length;
                };

                bascule.addEventListener('change', function () {
                    types.forEach(function (t) { t.checked = bascule.checked; });
                    bascule.indeterminate = false;
                });
                types.forEach(function (t) { t.addEventListener('change', synchroniser); });
                synchroniser();
            });
        });
    </script>
@endsection
