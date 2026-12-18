@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2 d-flex align-items-center">
                    <x-back-button :fallback="route('professeur.index')" class="btn btn-sm btn-alt-secondary mr-3" />
                    Disponibilités — {{ $professeur->nom }} {{ $professeur->prenom }}
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('professeur.index') }}">Enseignants</a></li>
                        <li class="breadcrumb-item">{{ $professeur->nom }} {{ $professeur->prenom }}</li>
                        <li class="breadcrumb-item">Disponibilités</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'success' ? 'success' : ($notification['type'] === 'warning' ? 'warning' : 'danger') }} alert-dismissable"
                role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Disponibilité hebdomadaire</h3>
            </div>
            <div class="block-content">
                @if ($professeur->type !== 'vacataire')
                    <div class="alert alert-info mb-0">
                        <i class="fa fa-info-circle mr-1"></i>
                        {{ $professeur->nom }} {{ $professeur->prenom }} est <strong>permanent</strong> : il est
                        disponible toute la journée, aucune configuration n'est nécessaire.
                    </div>
                @else
                    @unless ($canManage)
                        <div class="alert alert-info">
                            Consultation uniquement : seuls les directeurs de cycle et les secrétaires peuvent
                            modifier la disponibilité de cet enseignant.
                        </div>
                    @endunless

                    <p class="font-size-sm text-muted">
                        Déclarez les plages horaires durant lesquelles cet enseignant vacataire peut être
                        programmé. Sélectionnez un ou plusieurs jours pour leur appliquer la même plage horaire.
                        En dehors de ces plages, il ne pourra pas être placé dans un emploi du temps.
                    </p>

                    @php
                        $groupes = $disponibilites
                            ->groupBy(fn($d) => substr($d->heure_debut, 0, 5) . '-' . substr($d->heure_fin, 0, 5))
                            ->map(fn($items) => [
                                'jours' => $items->pluck('jour')->all(),
                                'heure_debut' => substr($items->first()->heure_debut, 0, 5),
                                'heure_fin' => substr($items->first()->heure_fin, 0, 5),
                            ])
                            ->values();
                    @endphp

                    <form action="{{ route('professeur.disponibilites.update', $professeur) }}" method="post"
                        id="form-disponibilites">
                        @csrf

                        <div id="plages-container">
                            @forelse ($groupes as $groupe)
                                <x-disponibilite-plage-row :jours="$jours" :selected-jours="$groupe['jours']"
                                    :heure-debut="$groupe['heure_debut']" :heure-fin="$groupe['heure_fin']"
                                    :can-manage="$canManage" />
                            @empty
                                <p class="text-muted font-italic" id="texte-aucune-plage">
                                    Aucune disponibilité déclarée pour le moment.
                                </p>
                            @endforelse
                        </div>

                        @if ($canManage)
                            <button type="button" class="btn btn-sm btn-alt-secondary mb-3" id="btn-ajouter-plage">
                                <i class="fa fa-plus mr-1"></i>Ajouter une plage
                            </button>

                            <div class="form-group text-center mb-0 pt-2 border-top">
                                <button class="btn btn-success mt-3" type="submit">
                                    <i class="fa fa-save mr-1"></i>Enregistrer
                                </button>
                                <x-back-button :fallback="route('professeur.index')" label="Annuler"
                                    class="btn btn-secondary mt-3" />
                            </div>
                        @endif
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($professeur->type === 'vacataire')
        <script>
            function initHeurePickers(scope) {
                scope.querySelectorAll('.js-heure-picker:not(.flatpickr-input)').forEach(function (input) {
                    flatpickr(input, {
                        noCalendar: true,
                        enableTime: true,
                        time_24hr: true,
                        dateFormat: 'H:i',
                        minuteIncrement: 5,
                        allowInput: true,
                    });
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                initHeurePickers(document);
            });
        </script>
    @endif

    @if ($professeur->type === 'vacataire' && $canManage)
        <template id="template-plage-row">
            <x-disponibilite-plage-row :jours="$jours" :selected-jours="[]" heure-debut="" heure-fin=""
                :can-manage="true" />
        </template>

        <script>
            (function () {
                var container = document.getElementById('plages-container');
                var template = document.getElementById('template-plage-row');
                var form = document.getElementById('form-disponibilites');

                document.getElementById('btn-ajouter-plage').addEventListener('click', function () {
                    var texteVide = document.getElementById('texte-aucune-plage');
                    if (texteVide) texteVide.remove();

                    container.insertAdjacentHTML('beforeend', template.innerHTML);
                    initHeurePickers(container.lastElementChild);
                    majDisponibiliteJours();
                });

                container.addEventListener('click', function (e) {
                    var btn = e.target.closest('.btn-remove-plage');
                    if (!btn) return;
                    btn.closest('.plage-row').remove();
                    majDisponibiliteJours();
                });

                // Empeche de selectionner un meme jour dans plusieurs plages : un jour deja
                // coche ailleurs est desactive tant qu'il n'est pas decoche de sa plage d'origine.
                function majDisponibiliteJours() {
                    var joursUtilises = new Set();
                    container.querySelectorAll('.jour-checkbox:checked').forEach(function (checkbox) {
                        joursUtilises.add(checkbox.value);
                    });

                    container.querySelectorAll('.jour-checkbox').forEach(function (checkbox) {
                        var indisponible = !checkbox.checked && joursUtilises.has(checkbox.value);
                        checkbox.disabled = indisponible;
                        checkbox.closest('.btn-jour').classList.toggle('disabled', indisponible);
                    });
                }

                container.addEventListener('change', function (e) {
                    if (e.target.classList.contains('jour-checkbox')) majDisponibiliteJours();
                });

                majDisponibiliteJours();

                form.addEventListener('submit', function () {
                    var index = 0;

                    form.querySelectorAll('.hidden-disponibilite').forEach(function (el) {
                        el.remove();
                    });

                    container.querySelectorAll('.plage-row').forEach(function (row) {
                        var heureDebut = row.querySelector('.input-heure-debut').value;
                        var heureFin = row.querySelector('.input-heure-fin').value;
                        if (!heureDebut || !heureFin) return;

                        row.querySelectorAll('.jour-checkbox:checked').forEach(function (checkbox) {
                            ['jour', 'heure_debut', 'heure_fin'].forEach(function (champ) {
                                var valeur = champ === 'jour' ? checkbox.value : (champ === 'heure_debut' ? heureDebut : heureFin);
                                var hidden = document.createElement('input');
                                hidden.type = 'hidden';
                                hidden.className = 'hidden-disponibilite';
                                hidden.name = 'disponibilites[' + index + '][' + champ + ']';
                                hidden.value = valeur;
                                form.appendChild(hidden);
                            });
                            index++;
                        });
                    });
                });
            })();
        </script>
    @endif
@endsection
