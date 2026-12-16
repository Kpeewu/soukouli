{{--
    Partial réutilisable : navigation Cycle > Niveau > Classe à plat, remplaçant les sous-menus
    imbriqués du sidebar. Variables attendues :
    - $cycles, $promotions : mêmes collections que $sidebarCycles/$sidebarPromotions
    - $leafRoute (string) : nom de route menant à l'action, prend la classe en paramètre
    - $leafLabel (string) : libellé du lien vers chaque classe
    - $leafBadge (bool, optionnel) : affiche l'effectif de la classe (eleves_count)
    - $promotionActionRoute / $promotionActionLabel (optionnel) : bouton d'action par niveau
      (ex: "Ajouter un groupe"), affiché seulement si $promotionActionRoute est fourni
    - $promotionActionCondition (bool, optionnel) : garde d'affichage du bouton ci-dessus
    - $navId (string, optionnel) : identifiant unique si plusieurs instances sur une même page
--}}
@php
    $navId = $navId ?? 'cycleClasseNav';
    $leafBadge = $leafBadge ?? false;
    $promotionActionRoute = $promotionActionRoute ?? null;
    $promotionActionLabel = $promotionActionLabel ?? null;
    $promotionActionCondition = $promotionActionCondition ?? false;
@endphp

@if ($promotions->count() > 0)
    <div class="block block-rounded">
        <div class="block-header block-header-default">
            <h3 class="block-title">{{ $leafLabel }}</h3>
            <div class="block-options" style="min-width: 260px;">
                <input type="search" class="form-control form-control-sm js-cycle-classe-search"
                    data-nav-id="{{ $navId }}" placeholder="Rechercher une classe ou un niveau...">
            </div>
        </div>
        <div class="block-content">
            @if ($cycles->count() > 1)
                <ul class="nav nav-tabs nav-tabs-alt" role="tablist">
                    @foreach ($cycles as $cycle)
                        @php $promotionsDuCycle = $promotions->where('cycle_id', $cycle->id); @endphp
                        @continue($promotionsDuCycle->count() === 0)
                        <li class="nav-item">
                            <a class="nav-link {{ $loop->first ? 'active' : '' }}"
                                href="#{{ $navId }}-cycle-{{ $cycle->id }}" data-toggle="tab">
                                {{ $cycle->nom }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="tab-content" id="{{ $navId }}">
                @foreach ($cycles as $cycle)
                    @php $promotionsDuCycle = $promotions->where('cycle_id', $cycle->id); @endphp
                    @continue($promotionsDuCycle->count() === 0)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                        id="{{ $navId }}-cycle-{{ $cycle->id }}" role="tabpanel">
                        <div class="pt-3">
                            @foreach ($promotionsDuCycle as $promotion)
                                @php $panelId = $navId . '-niv-' . $promotion->id; @endphp
                                <div class="js-cycle-classe-group border rounded mb-2" data-nav-id="{{ $navId }}"
                                    data-search="{{ Str::lower($cycle->nom . ' ' . $promotion->libelleComplet) }}">
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2">
                                        <a href="#" data-target="{{ $panelId }}" aria-expanded="false"
                                            aria-controls="{{ $panelId }}"
                                            class="d-flex align-items-center text-body font-w600 flex-fill js-cycle-classe-toggle"
                                            style="gap: .5rem;">
                                            <i class="fa fa-chevron-right js-chevron" style="transition: transform .15s ease-in-out; font-size: .75rem;"></i>
                                            {{ $promotion->libelleComplet }}
                                            <span class="badge badge-pill badge-light">{{ $promotion->classes->count() }} classe(s)</span>
                                        </a>
                                        @if ($promotionActionRoute && $promotionActionCondition)
                                            <a class="btn btn-sm btn-success ml-2" href="{{ route($promotionActionRoute, $promotion) }}">
                                                <i class="fa fa-plus"></i> {{ $promotionActionLabel }}
                                            </a>
                                        @endif
                                    </div>
                                    <div class="js-cycle-classe-panel" id="{{ $panelId }}">
                                        <div class="px-3 pb-3">
                                            @if ($promotion->classes->count() > 0)
                                                <div class="d-flex flex-wrap" style="gap: .5rem;">
                                                    @foreach ($promotion->classes as $classe)
                                                        <a href="{{ route($leafRoute, $classe) }}"
                                                            class="btn btn-outline-primary js-cycle-classe-item"
                                                            data-nav-id="{{ $navId }}"
                                                            data-search="{{ Str::lower($cycle->nom . ' ' . $promotion->libelleComplet . ' ' . $classe->nom) }}">
                                                            {{ $classe->nom }}
                                                            @if ($leafBadge)
                                                                <span class="badge badge-pill badge-light ml-1">{{ $classe->eleves_count ?? $classe->eleves->count() }}</span>
                                                            @endif
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-muted font-italic mb-0">Aucune classe pour ce niveau.</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @once
        <style>
            .js-cycle-classe-panel {
                display: none;
            }

            .js-cycle-classe-panel.show {
                display: block;
            }

            .js-cycle-classe-toggle[aria-expanded="true"] .js-chevron {
                transform: rotate(90deg);
            }
        </style>
        <script>
            document.addEventListener('click', function (e) {
                var toggle = e.target.closest('.js-cycle-classe-toggle');
                if (!toggle) return;

                e.preventDefault();

                var panel = document.getElementById(toggle.dataset.target);
                if (!panel) return;

                var expanded = panel.classList.toggle('show');
                toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });

            document.addEventListener('input', function (e) {
                if (!e.target.classList.contains('js-cycle-classe-search')) return;

                var navId = e.target.dataset.navId;
                var query = e.target.value.trim().toLowerCase();

                document.querySelectorAll('.js-cycle-classe-group[data-nav-id="' + navId + '"]').forEach(function (group) {
                    var groupVisible = false;

                    group.querySelectorAll('.js-cycle-classe-item').forEach(function (item) {
                        var match = !query || item.dataset.search.indexOf(query) !== -1;
                        item.style.display = match ? '' : 'none';
                        if (match) groupVisible = true;
                    });

                    group.style.display = groupVisible ? '' : 'none';

                    var toggle = group.querySelector('.js-cycle-classe-toggle');
                    var panel = group.querySelector('.js-cycle-classe-panel');
                    if (toggle && panel) {
                        var shouldExpand = Boolean(query && groupVisible);
                        panel.classList.toggle('show', shouldExpand);
                        toggle.setAttribute('aria-expanded', shouldExpand ? 'true' : 'false');
                    }
                });
            });
        </script>
    @endonce
@else
    <div class="alert alert-info">Aucune classe accessible pour le moment.</div>
@endif
