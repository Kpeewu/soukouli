{{--
    Partial réutilisable : navigation Cycle > Niveau, pour les actions qui s'arrêtent au niveau
    (promotion) sans descendre jusqu'à la classe (ex: devoirs/compositions, qui se créent et se
    consultent par matière au niveau de la promotion). Variables attendues :
    - $cycles, $promotions : mêmes collections que $sidebarCycles/$sidebarPromotions
    - $leafRoute (string) : nom de route menant à l'action, prend la promotion en paramètre
    - $leafLabel (string) : titre du bloc
    - $navId (string, optionnel) : identifiant unique si plusieurs instances sur une même page
--}}
@php
    $navId = $navId ?? 'cyclePromotionNav';
@endphp

@if ($promotions->count() > 0)
    <div class="block block-rounded">
        <div class="block-header block-header-default">
            <h3 class="block-title">{{ $leafLabel }}</h3>
            <div class="block-options" style="min-width: 260px;">
                <input type="search" class="form-control form-control-sm js-cycle-promotion-search"
                    data-nav-id="{{ $navId }}" placeholder="Rechercher un niveau...">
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
                        <div class="d-flex flex-wrap pt-3 pb-3" style="gap: .5rem;">
                            @foreach ($promotionsDuCycle as $promotion)
                                <a href="{{ route($leafRoute, $promotion) }}"
                                    class="btn btn-outline-primary js-cycle-promotion-item"
                                    data-nav-id="{{ $navId }}"
                                    data-search="{{ Str::lower($cycle->nom . ' ' . $promotion->libelleComplet) }}">
                                    {{ $promotion->libelleComplet }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @once
        <script>
            document.addEventListener('input', function (e) {
                if (!e.target.classList.contains('js-cycle-promotion-search')) return;

                var navId = e.target.dataset.navId;
                var query = e.target.value.trim().toLowerCase();

                document.querySelectorAll('.js-cycle-promotion-item[data-nav-id="' + navId + '"]').forEach(function (item) {
                    var match = !query || item.dataset.search.indexOf(query) !== -1;
                    item.style.display = match ? '' : 'none';
                });
            });
        </script>
    @endonce
@else
    <div class="alert alert-info">Aucun niveau accessible pour le moment.</div>
@endif
