{{-- Planning de la semaine de l'enseignant (tableau de bord). Données : HomeController::getPlanningSemaineProfesseur --}}
<div class="block block-rounded" id="planning-semaine">
    <div class="block-header block-header-default">
        <h3 class="block-title">
            <i class="fa fa-calendar-week mr-1 text-primary"></i> Mon planning de la semaine
            <small class="text-muted ml-1">
                du {{ $planningDebut->translatedFormat('d F') }} au {{ $planningFin->translatedFormat('d F Y') }}
            </small>
        </h3>
        <div class="block-options">
            <span class="badge badge-pill badge-primary mr-1">{{ $planningNbSeances }} séance(s)</span>
            <span class="badge badge-pill badge-secondary">{{ str_replace('.', ',', $planningHeures) }} h</span>
        </div>
    </div>
    <div class="block-content pb-3">
        @if ($planningNbSeances === 0)
            <p class="text-muted mb-3">Aucune séance programmée dans votre emploi du temps pour cette semaine.</p>
        @endif

        <div class="row">
            @foreach ($planningSemaine as $jour)
                @php
                    $estAujourdhui = $jour['date']->isToday();
                    $estPasse = $jour['date']->lt(today());
                @endphp
                <div class="col-sm-6 col-lg-4 col-xl-2 mb-3">
                    <div class="h-100 rounded border {{ $estAujourdhui ? 'border-primary' : '' }} {{ $estPasse ? 'bg-body-light' : '' }}"
                        style="{{ $estAujourdhui ? 'border-width: 2px !important;' : '' }}">
                        <div class="px-2 py-1 border-bottom d-flex justify-content-between align-items-center {{ $estAujourdhui ? 'bg-primary text-white' : '' }}">
                            <span class="font-w600">{{ ucfirst($jour['jour']) }}</span>
                            <span class="font-size-sm {{ $estAujourdhui ? '' : 'text-muted' }}">
                                {{ $estAujourdhui ? "Aujourd'hui" : $jour['date']->translatedFormat('d M') }}
                            </span>
                        </div>
                        <div class="p-2 {{ $estPasse ? 'text-muted' : '' }}">
                            @forelse ($jour['seances'] as $item)
                                @php
                                    $seance = $item['seance'];
                                    $statut = $item['statut'];
                                @endphp
                                <div class="mb-2 pl-2 font-size-sm "
                                    style="border-left: 3px solid {{ in_array($statut, ['en_cours', 'prochaine']) ? 'var(--couleur-principale, #5179d6)' : '#dfe3ea' }};{{ $statut === 'passee' ? ' opacity: .55;' : '' }}">
                                    <div class="font-w600">
                                        {{ substr($seance->heure_debut, 0, 5) }} – {{ substr($seance->heure_fin, 0, 5) }}
                                        @if ($statut === 'en_cours')
                                            <span class="badge badge-success ml-1">En cours</span>
                                        @elseif ($statut === 'prochaine')
                                            <span class="badge badge-info ml-1">Prochain</span>
                                        @endif
                                    </div>
                                    <div>{{ $seance->cours->matiere->intitule ?? $seance->cours->nom }}</div>
                                    <div class="text-muted">{{ $seance->cours->classe->nom ?? '' }}</div>
                                </div>
                            @empty
                                <div class="font-size-sm text-muted">Pas de cours</div>
                            @endforelse

                            @foreach ($jour['devoirs'] as $devoir)
                                <div class="mt-1 font-size-sm text-warning" title="{{ $devoir->titre }}">
                                    <i class="fa fa-book-open mr-1"></i>À rendre : {{ \Illuminate\Support\Str::limit($devoir->titre, 28) }}
                                    <span class="text-muted">({{ $devoir->cours->classe->nom ?? '' }})</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <a href="{{ route('emploi_du_temps.mine') }}" class="btn btn-sm btn-alt-primary">
            <i class="si si-clock mr-1"></i> Voir mon emploi du temps complet
        </a>
        <a href="{{ route('devoir_maison.create') }}" class="btn btn-sm btn-alt-secondary ml-1">
            <i class="fa fa-plus mr-1"></i> Nouveau devoir de maison
        </a>
    </div>
</div>
