@extends('layouts.dashboard')

@section('main-content')
    @php $vueParent = ($espace ?? 'eleve') === 'parent'; @endphp
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    @if ($vueParent)
                        {{ $eleve->prenom }} {{ $eleve->nom }}
                    @else
                        Bonjour {{ $eleve->prenom }}
                    @endif
                    @if ($classe)
                        <small class="d-block d-sm-inline-block mt-2 mt-sm-0 font-size-base font-w400 text-muted">
                            {{ $classe->nom }}
                        </small>
                    @endif
                </h1>
                @if ($vueParent)
                    @include('espace_parent._selecteur_enfant')
                @endif
            </div>
        </div>
    </div>

    <div class="content">
        @include('espace_eleve._notification')

        @unless ($classe)
            <div class="alert alert-warning">{{ $vueParent ? "{$eleve->prenom} n'est inscrit(e)" : "Vous n'êtes inscrit(e)" }} dans aucune classe pour le moment.</div>
        @endunless

        <div class="row">
            {{-- Cours suivant --}}
            <div class="col-lg-6">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title"><i class="fa fa-clock mr-1 text-primary"></i> Cours suivant</h3>
                    </div>
                    <div class="block-content pb-4">
                        @if ($prochaine)
                            @php
                                $seance = $prochaine['seance'];
                                $titre = $seance->cours_id
                                    ? ($seance->cours->matiere->intitule ?? $seance->cours->nom)
                                    : $seance->libelle_devoir;
                                $quand = match (true) {
                                    $prochaine['en_cours'] => null,
                                    $prochaine['decalage_jours'] === 0 => "Aujourd'hui",
                                    $prochaine['decalage_jours'] === 1 => 'Demain',
                                    default => ucfirst($prochaine['jour']),
                                };
                            @endphp
                            <div class="d-flex align-items-center">
                                <div class="mr-3 text-center" style="min-width: 90px;">
                                    <div class="font-size-h3 font-w700 text-primary">{{ substr($seance->heure_debut, 0, 5) }}</div>
                                    <div class="font-size-sm text-muted">à {{ substr($seance->heure_fin, 0, 5) }}</div>
                                </div>
                                <div>
                                    <div class="font-size-h4 font-w600 mb-1">{{ $titre }}</div>
                                    @if ($seance->cours_id)
                                        <div class="text-muted">
                                            @if ($seance->cours->professeur)
                                                {{ $seance->cours->professeur->nom }} {{ $seance->cours->professeur->prenom }}
                                            @else
                                                Professeur non assigné
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge badge-secondary">Devoir</span>
                                    @endif
                                    <div class="mt-1">
                                        @if ($prochaine['en_cours'])
                                            <span class="badge badge-success">En cours</span>
                                        @else
                                            <span class="badge badge-info">{{ $quand }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @else
                            <p class="text-muted mb-0">Aucun cours programmé dans {{ $vueParent ? 'son' : 'votre' }} emploi du temps.</p>
                        @endif
                        <a href="{{ $lien('emploi-du-temps') }}" class="btn btn-sm btn-alt-primary mt-3">
                            <i class="fa fa-calendar-alt mr-1"></i> Voir {{ $vueParent ? 'son' : 'mon' }} emploi du temps
                        </a>
                    </div>
                </div>
            </div>

            {{-- Frais de scolarité --}}
            <div class="col-lg-6">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title"><i class="fa fa-wallet mr-1 text-primary"></i> Frais de scolarité</h3>
                    </div>
                    <div class="block-content pb-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="font-size-sm text-muted text-uppercase">Total</div>
                                <div class="font-w600">{{ number_format($totalFrais, 0, ',', ' ') }} FCFA</div>
                            </div>
                            <div class="col-4">
                                <div class="font-size-sm text-muted text-uppercase">Payé</div>
                                <div class="font-w600 text-success">{{ number_format($totalPaye, 0, ',', ' ') }} FCFA</div>
                            </div>
                            <div class="col-4">
                                <div class="font-size-sm text-muted text-uppercase">Reste</div>
                                <div class="font-w600 {{ $soldeRestant > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($soldeRestant, 0, ',', ' ') }} FCFA
                                </div>
                            </div>
                        </div>
                        @if ($soldeRestant <= 0)
                            <div class="alert alert-success mt-3 mb-0"><i class="fa fa-check mr-1"></i> Frais entièrement réglés.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Assiduité de l'année --}}
            <div class="col-lg-6">
                <div class="block block-rounded" id="assiduite">
                    <div class="block-header block-header-default">
                        <h3 class="block-title"><i class="fa fa-user-clock mr-1 text-primary"></i> Assiduité de l'année</h3>
                    </div>
                    <div class="block-content pb-3">
                        @php $heuresAbsence = rtrim(rtrim(number_format($assiduite['heures'], 1, ',', ''), '0'), ','); @endphp
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <div class="font-size-sm text-muted text-uppercase">Absences</div>
                                <div class="font-w600 {{ $assiduite['heures'] > 0 ? 'text-warning' : 'text-success' }}">{{ $heuresAbsence }} h</div>
                            </div>
                            <div class="col-4">
                                <div class="font-size-sm text-muted text-uppercase">Retards</div>
                                <div class="font-w600 {{ $assiduite['retards'] > 0 ? 'text-warning' : 'text-success' }}">{{ $assiduite['retards'] }}</div>
                            </div>
                            <div class="col-4">
                                <div class="font-size-sm text-muted text-uppercase">Sanctions</div>
                                <div class="font-w600 {{ count($assiduite['sanctions']) > 0 ? 'text-danger' : 'text-success' }}">{{ count($assiduite['sanctions']) }}</div>
                            </div>
                        </div>
                        @forelse ($assiduite['evenements'] as $evenement)
                            <div class="d-flex justify-content-between border-bottom py-1 font-size-sm">
                                <span>
                                    <i class="fa {{ $evenement['type'] === 'absence' ? 'fa-user-times text-warning' : 'fa-clock text-info' }} mr-1"></i>
                                    {{ $evenement['detail'] }}
                                </span>
                                <span class="text-muted">{{ $evenement['date']->format('d/m/Y') }}</span>
                            </div>
                        @empty
                            <p class="text-muted mb-0"><i class="fa fa-check mr-1 text-success"></i> Aucune absence ni retard cette année.</p>
                        @endforelse
                        @foreach ($assiduite['sanctions'] as $sanction)
                            <div class="font-size-sm text-danger mt-1"><i class="fa fa-gavel mr-1"></i> {{ $sanction }}</div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Derniers paiements --}}
            <div class="col-lg-6">
                <div class="block block-rounded" id="paiements">
                    <div class="block-header block-header-default">
                        <h3 class="block-title"><i class="fa fa-receipt mr-1 text-primary"></i> Derniers paiements</h3>
                    </div>
                    <div class="block-content pb-3">
                        @forelse ($derniersPaiements as $paiement)
                            <div class="d-flex justify-content-between border-bottom py-1 font-size-sm">
                                <span>{{ $paiement->motif }}</span>
                                <span>
                                    <span class="font-w600 text-success">{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</span>
                                    <span class="text-muted ml-2">{{ $paiement->date_paiement?->format('d/m/Y') }}</span>
                                </span>
                            </div>
                        @empty
                            <p class="text-muted mb-0">Aucun paiement enregistré cette année.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Devoirs de maison à rendre cette semaine --}}
        <div class="block block-rounded" id="devoirs-semaine">
            <div class="block-header block-header-default">
                <h3 class="block-title">
                    <i class="fa fa-book-open mr-1 text-primary"></i> Devoirs à rendre cette semaine
                    <small class="text-muted ml-1">jusqu'au {{ $finSemaine->translatedFormat('l d F') }}</small>
                </h3>
                @if ($devoirsSemaine->isNotEmpty())
                    <div class="block-options">
                        <span class="badge badge-pill badge-primary">{{ $devoirsSemaine->count() }}</span>
                    </div>
                @endif
            </div>
            <div class="block-content pb-3">
                @forelse ($devoirsSemaine as $devoir)
                    @include('espace_eleve._devoir_maison', ['devoir' => $devoir])
                @empty
                    <p class="text-muted mb-0"><i class="fa fa-check mr-1 text-success"></i> Aucun devoir à rendre cette semaine.</p>
                @endforelse
                <a href="{{ $lien('devoirs-maison') }}" class="btn btn-sm btn-alt-primary mt-3">
                    <i class="fa fa-list mr-1"></i> Tous {{ $vueParent ? 'ses' : 'mes' }} devoirs de maison
                </a>
            </div>
        </div>

        {{-- Bulletins --}}
        <div class="block block-rounded" id="mes-bulletins">
            <div class="block-header block-header-default">
                <h3 class="block-title"><i class="fa fa-file-pdf mr-1 text-primary"></i> {{ $vueParent ? 'Bulletins' : 'Mes bulletins' }}</h3>
            </div>
            <div class="block-content pb-3">
                @unless ($bulletinsDisponibles)
                    <p class="text-muted">
                        <i class="fa fa-lock mr-1"></i>
                        Les bulletins seront disponibles une fois les frais de scolarité entièrement réglés
                        (reste à payer : <strong>{{ number_format($soldeRestant, 0, ',', ' ') }} FCFA</strong>).
                    </p>
                @endunless
                <div class="row">
                    @forelse ($trimestres as $trimestre)
                        <div class="col-sm-6 col-lg-4 mb-2">
                            @if ($bulletinsDisponibles)
                                <a href="{{ $lien('bulletin', $trimestre) }}" target="_blank"
                                    class="btn btn-block btn-alt-primary text-left">
                                    <i class="fa fa-download mr-1"></i> {{ substr($trimestre->intitule, 0, 11) }}
                                </a>
                            @else
                                <button type="button" class="btn btn-block btn-alt-secondary text-left" disabled>
                                    <i class="fa fa-lock mr-1"></i> {{ substr($trimestre->intitule, 0, 11) }}
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="col-12 text-muted">Aucun trimestre défini.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Comptes des parents (espace élève) : identifiants à leur transmettre --}}
        @if (!$vueParent && isset($comptesParents) && $comptesParents->isNotEmpty())
            <div class="block block-rounded" id="comptes-parents">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-users mr-1 text-primary"></i> Comptes de mes parents</h3>
                </div>
                <div class="block-content pb-3">
                    <p class="text-muted font-size-sm">
                        Transmettez à chacun ses identifiants : ils pourront suivre vos notes, votre emploi du temps et vos bulletins.
                        Le mot de passe disparaît d'ici dès que le parent l'a changé.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-vcenter mb-0">
                            <thead>
                                <tr>
                                    <th>Lien</th>
                                    <th>Nom</th>
                                    <th>Nom d'utilisateur</th>
                                    <th>Mot de passe</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($comptesParents as $parent)
                                    <tr>
                                        <td><span class="badge badge-primary">{{ \App\Services\ParentCompteService::LIENS[$parent->pivot->lien] ?? '' }}</span></td>
                                        <td>{{ $parent->nomComplet() }}</td>
                                        <td><code class="font-w600">{{ $parent->username }}</code></td>
                                        <td>
                                            @if ($parent->mot_de_passe_initial)
                                                <code class="font-w600">{{ $parent->mot_de_passe_initial }}</code>
                                                <button type="button" class="btn btn-sm btn-alt-primary ml-1 js-copier-identifiants"
                                                    title="Copier les identifiants"
                                                    data-copie="Nom d'utilisateur : {{ $parent->username }} / Mot de passe : {{ $parent->mot_de_passe_initial }}">
                                                    <i class="fa fa-copy"></i>
                                                </button>
                                            @else
                                                <span class="text-muted font-size-sm"><i class="fa fa-check-circle text-success mr-1"></i> Mot de passe personnalisé</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <script>
                document.addEventListener('click', function (e) {
                    var bouton = e.target.closest('.js-copier-identifiants');
                    if (!bouton || !navigator.clipboard) return;
                    navigator.clipboard.writeText(bouton.dataset.copie).then(function () {
                        bouton.innerHTML = '<i class="fa fa-check"></i>';
                    });
                });
            </script>
        @endif
    </div>
@endsection
