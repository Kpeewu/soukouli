@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Grille horaire — {{ $promotion->libelleComplet }}
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('grille_horaire.overview') }}">Configuration des grilles horaires</a></li>
                        <li class="breadcrumb-item">{{ $promotion->libelleComplet }}</li>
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

        @unless ($canManage)
            <div class="alert alert-info">
                <i class="fa fa-info-circle mr-1" aria-hidden="true"></i>Consultation uniquement : seuls les
                directeurs de cycle et les secrétaires peuvent modifier cette grille.
            </div>
        @endunless

        <form action="{{ route('grille_horaire.update', $promotion) }}" method="post" id="form-grille">
            @csrf

            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-clock mr-2 text-primary" aria-hidden="true"></i>Plage
                        d'enseignement de la journée</h3>
                </div>
                <div class="block-content">
                    <p class="font-size-sm text-muted">
                        Détermine la fenêtre de la journée dans laquelle les cours peuvent être placés, ainsi que la
                        durée d'un créneau de cours.
                    </p>

                    <div class="row">
                        <div class="form-group col-sm-6 col-lg-3">
                            <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2"
                                for="heure_debut">Début de la journée</label>
                            <input type="text" id="heure_debut" name="heure_debut"
                                class="js-heure-picker js-apercu-source form-control form-control-alt text-center font-size-lg font-w600 @error('heure_debut') is-invalid @enderror"
                                value="{{ old('heure_debut', $grille->heure_debut ?? '08:00') }}" placeholder="--:--"
                                required @disabled(!$canManage)>
                            @error('heure_debut')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group col-sm-6 col-lg-3">
                            <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2"
                                for="heure_fin">Fin de la journée</label>
                            <input type="text" id="heure_fin" name="heure_fin"
                                class="js-heure-picker js-apercu-source form-control form-control-alt text-center font-size-lg font-w600 @error('heure_fin') is-invalid @enderror"
                                value="{{ old('heure_fin', $grille->heure_fin ?? '17:00') }}" placeholder="--:--"
                                required @disabled(!$canManage)>
                            @error('heure_fin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group col-sm-6 col-lg-4">
                            <label class="d-block text-nowrap font-w600 font-size-sm text-uppercase text-muted mb-2"
                                for="duree_creneau_minutes">Durée d'une heure de cours</label>
                            <div class="input-group">
                                <input type="number" id="duree_creneau_minutes" name="duree_creneau_minutes" min="5"
                                    max="240"
                                    class="form-control form-control-alt text-center font-size-lg font-w600 @error('duree_creneau_minutes') is-invalid @enderror"
                                    value="{{ old('duree_creneau_minutes', $grille->duree_creneau_minutes ?? 60) }}"
                                    required @disabled(!$canManage)>
                                <div class="input-group-append">
                                    <span class="input-group-text">min</span>
                                </div>
                            </div>
                            @error('duree_creneau_minutes')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-stream mr-2 text-primary" aria-hidden="true"></i>Aperçu
                        de la journée</h3>
                </div>
                <div class="block-content">
                    <p class="font-size-sm text-muted mb-3">
                        Les pauses (récréation, déjeuner...) sont retirées de la plage d'enseignement : aucun cours
                        n'y est jamais placé.
                    </p>
                    <div id="apercu-erreur" class="alert alert-warning font-size-sm d-none mb-0">
                        <i class="fa fa-exclamation-triangle mr-1" aria-hidden="true"></i>L'heure de fin doit être
                        postérieure à l'heure de début pour afficher l'aperçu.
                    </div>
                    <div id="apercu-barre" class="apercu-barre"></div>
                    <div class="d-flex justify-content-between font-size-sm text-muted mt-1">
                        <span class="d-inline-flex align-items-center"><span class="apercu-puce apercu-puce-cours mr-1"></span>Cours</span>
                        <span class="d-inline-flex align-items-center"><span class="apercu-puce apercu-puce-pause mr-1"></span>Pause</span>
                    </div>
                </div>
            </div>

            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-coffee mr-2 text-primary" aria-hidden="true"></i>Pauses
                    </h3>
                    @if ($canManage)
                        <div class="block-options">
                            <button type="button" class="btn btn-sm btn-alt-secondary" id="btn-ajouter-pause">
                                <i class="fa fa-plus mr-1" aria-hidden="true"></i>Ajouter une pause
                            </button>
                        </div>
                    @endif
                </div>
                <div class="block-content">
                    <p class="font-size-sm text-muted">
                        Déclarez les moments de la journée où aucun cours ne doit être placé.
                    </p>

                    <div id="pauses-container">
                        @forelse ($pauses as $i => $pause)
                            <div class="pause-row border rounded-sm p-3 mb-2 bg-body-light">
                                <div class="d-flex flex-wrap align-items-start justify-content-between">
                                    <div class="form-group mb-2 mr-md-3 mb-md-0 flex-grow-1">
                                        <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Libellé</label>
                                        <input type="text" name="pauses[{{ $i }}][nom]"
                                            class="form-control form-control-alt" value="{{ $pause->nom }}"
                                            placeholder="Récréation, pause déjeuner..." @disabled(!$canManage)>
                                    </div>
                                    <div class="form-group mb-2 mr-md-3 mb-md-0">
                                        <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Début</label>
                                        <input type="text" name="pauses[{{ $i }}][heure_debut]"
                                            class="js-heure-picker js-apercu-source form-control form-control-alt text-center"
                                            value="{{ $pause->heure_debut }}" placeholder="--:--" required
                                            @disabled(!$canManage)>
                                    </div>
                                    <div class="form-group mb-2 mb-md-0">
                                        <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Durée</label>
                                        <div class="input-group">
                                            <input type="number" name="pauses[{{ $i }}][duree_minutes]" min="1"
                                                max="180" class="input-duree-pause js-apercu-source form-control form-control-alt text-center"
                                                value="{{ $pause->duree_minutes }}" required @disabled(!$canManage)>
                                            <div class="input-group-append">
                                                <span class="input-group-text">min</span>
                                            </div>
                                        </div>
                                    </div>
                                    @if ($canManage)
                                        <div class="form-group mb-0 ml-md-3">
                                            <label class="d-block font-size-sm text-uppercase mb-2 invisible">Suppr.</label>
                                            <button type="button" class="btn btn-sm btn-alt-danger btn-remove-pause"
                                                title="Supprimer cette pause">
                                                <i class="fa fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted font-italic" id="texte-aucune-pause">
                                Aucune pause déclarée pour le moment.
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>

            @if ($canManage)
                <div class="form-group text-center mt-4 mb-0">
                    <button class="btn btn-success" type="submit">
                        <i class="fa fa-save mr-1" aria-hidden="true"></i>Enregistrer
                    </button>
                    <x-back-button :fallback="route('grille_horaire.overview')" label="Annuler"
                        class="btn btn-secondary" />
                </div>
            @endif
        </form>
    </div>

    <style>
        .apercu-barre {
            display: flex;
            width: 100%;
            height: 3rem;
            border-radius: .25rem;
            overflow: hidden;
            background-color: rgba(0, 0, 0, .05);
        }

        .apercu-segment {
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: .75rem;
            font-weight: 600;
            color: #fff;
            white-space: nowrap;
            border-right: 1px solid rgba(255, 255, 255, .6);
        }

        .apercu-segment:last-child {
            border-right: none;
        }

        .apercu-segment-cours {
            background-color: #3b7ddd;
        }

        .apercu-segment-pause {
            background-color: #b0b6bd;
        }

        .apercu-puce {
            display: inline-block;
            width: .65rem;
            height: .65rem;
            border-radius: 50%;
        }

        .apercu-puce-cours {
            background-color: #3b7ddd;
        }

        .apercu-puce-pause {
            background-color: #b0b6bd;
        }
    </style>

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

        function versMinutes(heure) {
            if (!heure || !/^\d{1,2}:\d{2}$/.test(heure)) return null;
            var parts = heure.split(':');
            return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
        }

        function versHeure(minutes) {
            var h = Math.floor(minutes / 60).toString().padStart(2, '0');
            var m = (minutes % 60).toString().padStart(2, '0');
            return h + ':' + m;
        }

        function redessinerApercu() {
            var conteneur = document.getElementById('apercu-barre');
            var messageErreur = document.getElementById('apercu-erreur');
            var debut = versMinutes(document.getElementById('heure_debut').value);
            var fin = versMinutes(document.getElementById('heure_fin').value);

            if (debut === null || fin === null || fin <= debut) {
                conteneur.innerHTML = '';
                messageErreur.classList.remove('d-none');
                return;
            }
            messageErreur.classList.add('d-none');

            var pauses = [];
            document.querySelectorAll('#pauses-container .pause-row').forEach(function (row) {
                var pDebut = versMinutes(row.querySelector('.js-heure-picker').value);
                var pDuree = parseInt(row.querySelector('.input-duree-pause').value, 10);
                if (pDebut !== null && pDuree > 0) {
                    pauses.push({ debut: pDebut, fin: pDebut + pDuree });
                }
            });
            pauses.sort(function (a, b) {
                return a.debut - b.debut;
            });

            var segments = [];
            var curseur = debut;
            pauses.forEach(function (p) {
                var pDebut = Math.max(p.debut, debut);
                var pFin = Math.min(p.fin, fin);
                if (pFin <= pDebut) return;
                if (pDebut > curseur) segments.push({ type: 'cours', debut: curseur, fin: pDebut });
                segments.push({ type: 'pause', debut: pDebut, fin: pFin });
                curseur = Math.max(curseur, pFin);
            });
            if (curseur < fin) segments.push({ type: 'cours', debut: curseur, fin: fin });

            var total = fin - debut;
            conteneur.innerHTML = segments.map(function (s) {
                var pct = (s.fin - s.debut) / total * 100;
                var label = versHeure(s.debut) + '–' + versHeure(s.fin);
                return '<div class="apercu-segment apercu-segment-' + s.type + '" style="width:' + pct + '%" title="' + label + '">' +
                    (pct > 8 ? label : '') + '</div>';
            }).join('');
        }

        document.addEventListener('DOMContentLoaded', function () {
            initHeurePickers(document);

            ['input', 'change'].forEach(function (evenement) {
                document.addEventListener(evenement, function (e) {
                    if (e.target.classList && e.target.classList.contains('js-apercu-source')) redessinerApercu();
                });
            });

            redessinerApercu();
        });
    </script>

    @if ($canManage)
        <template id="template-pause-row">
            <div class="pause-row border rounded-sm p-3 mb-2 bg-body-light">
                <div class="d-flex flex-wrap align-items-start justify-content-between">
                    <div class="form-group mb-2 mr-md-3 mb-md-0 flex-grow-1">
                        <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Libellé</label>
                        <input type="text" name="pauses[__INDEX__][nom]" class="form-control form-control-alt"
                            placeholder="Récréation, pause déjeuner...">
                    </div>
                    <div class="form-group mb-2 mr-md-3 mb-md-0">
                        <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Début</label>
                        <input type="text" name="pauses[__INDEX__][heure_debut]"
                            class="js-heure-picker js-apercu-source form-control form-control-alt text-center"
                            placeholder="--:--" required>
                    </div>
                    <div class="form-group mb-2 mb-md-0">
                        <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Durée</label>
                        <div class="input-group">
                            <input type="number" name="pauses[__INDEX__][duree_minutes]" min="1" max="180"
                                class="input-duree-pause js-apercu-source form-control form-control-alt text-center"
                                required>
                            <div class="input-group-append">
                                <span class="input-group-text">min</span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0 ml-md-3">
                        <label class="d-block font-size-sm text-uppercase mb-2 invisible">Suppr.</label>
                        <button type="button" class="btn btn-sm btn-alt-danger btn-remove-pause"
                            title="Supprimer cette pause">
                            <i class="fa fa-trash" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <script>
            (function () {
                var container = document.getElementById('pauses-container');
                var template = document.getElementById('template-pause-row');
                var index = {{ $pauses->count() }};

                document.getElementById('btn-ajouter-pause').addEventListener('click', function () {
                    var texteVide = document.getElementById('texte-aucune-pause');
                    if (texteVide) texteVide.remove();

                    var html = template.innerHTML.replace(/__INDEX__/g, index++);
                    container.insertAdjacentHTML('beforeend', html);
                    initHeurePickers(container.lastElementChild);
                    redessinerApercu();
                });

                container.addEventListener('click', function (e) {
                    var btn = e.target.closest('.btn-remove-pause');
                    if (!btn) return;
                    btn.closest('.pause-row').remove();
                    redessinerApercu();
                });
            })();
        </script>
    @endif
@endsection
