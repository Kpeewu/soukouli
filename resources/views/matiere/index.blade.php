@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Liste des matières
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">{{ $annee }}</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">Matières</a></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

        <!---- Copiez collez (il s'agit des alertes pour le retour d'actions)----->

        @if ($notification = Session::get('notification'))
            @if ($notification['type'] === 'success')
                <div class="alert alert-success alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
            @if ($notification['type'] === 'warning')
                <div class="alert alert-warning alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
            @if ($notification['type'] === 'error')
                <div class="alert alert-danger alert-dismissable" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <p class="mb-0">{{ $notification['message'] }}</p>
                </div>
            @endif
        @endif

        <!---- Copiez collez ----->

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">
                    Matières
                    <span class="badge badge-pill badge-light align-text-bottom">{{ count($matieres) }}</span>
                </h3>
                <div class="d-flex align-items-center flex-wrap" style="gap: .5rem; min-width: 0;">
                    <input type="search" class="form-control form-control-sm js-matiere-search"
                        style="min-width: 0; flex: 1 1 140px; max-width: 220px;" placeholder="Rechercher une matière...">
                    @if ($canManage)
                        <a class="btn btn-sm btn-success text-nowrap" href="{{ route('matiere.create') }}">
                            <i class="fa fa-plus mr-1"></i> Nouvelle matière
                        </a>
                    @endif
                </div>
            </div>
            <div class="block-content">
                <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center mb-3">
                    <p class="font-size-sm text-muted mb-2 mb-sm-0">
                        Voici la liste des matières enseignées dans les différents niveaux de l'établissement.
                    </p>
                    @if (count($matieres) > 0)
                        <div class="d-flex align-items-center font-size-sm text-muted text-nowrap">
                            Afficher
                            <select class="form-control form-control-sm js-matiere-page-size mx-2" style="width: auto;" autocomplete="off">
                                <option value="9">9</option>
                                <option value="18">18</option>
                                <option value="36">36</option>
                                <option value="all">Tous</option>
                            </select>
                            par page
                        </div>
                    @endif
                </div>

                @if (count($matieres) > 0)
                    <div class="row js-matiere-list">
                        @foreach ($matieres as $matiere)
                            <div class="col-md-6 col-xl-4 d-flex js-matiere-item" style="min-width: 0;"
                                data-search="{{ Str::lower($matiere['matiere']->intitule) }}">
                                <div class="block block-rounded block-bordered flex-fill mb-3" style="min-width: 0;">
                                    <div class="block-content block-content-full d-flex align-items-start" style="min-width: 0;">
                                        <div class="item item-circle bg-primary-light mr-3" style="width: 2.5rem; height: 2.5rem; flex-shrink: 0;">
                                            <i class="fa fa-book text-primary"></i>
                                        </div>
                                        <div class="flex-fill" style="min-width: 0;">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div class="font-w600 text-truncate" style="min-width: 0;" title="{{ $matiere['matiere']->intitule }}">
                                                    {{ $matiere['matiere']->intitule }}
                                                </div>
                                                @if ($canManage)
                                                    <form action="{{ route('matiere.delete', $matiere['matiere']) }}"
                                                        method="post" onsubmit="return Confirm()" class="ml-2" style="flex-shrink: 0;">
                                                        @method('delete')
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0"
                                                            title="Supprimer">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                            <div class="font-size-sm text-muted mb-2">
                                                {{ count($matiere['niveaux']) }} niveau{{ count($matiere['niveaux']) > 1 ? 'x' : '' }}
                                                d'enseignement
                                            </div>
                                            <div>
                                                @foreach ($matiere['niveaux'] as $niveau)
                                                    <span class="badge {{ $niveau['badge'] }} mb-1">{{ $niveau['nom'] }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="js-matiere-empty text-center text-muted py-5" style="display: none;">
                        <i class="fa fa-search fa-2x mb-2 d-block"></i>
                        Aucune matière ne correspond à votre recherche.
                    </div>
                    <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center js-matiere-pager-wrap">
                        <div class="font-size-sm text-muted mb-2 mb-sm-0 js-matiere-summary"></div>
                        <ul class="pagination pagination-sm mb-0 js-matiere-pagination"></ul>
                    </div>
                @else
                    <div class="text-center text-muted py-5">
                        <i class="fa fa-book fa-2x mb-2 d-block"></i>
                        Pas de matières disponibles
                    </div>
                @endif
            </div>
        </div>

    </div>

    <script>
        function Confirm() {
            return confirm("Voulez vous supprimer la matière ?")
        }

        (function () {
            var items = Array.prototype.slice.call(document.querySelectorAll('.js-matiere-item'));
            if (!items.length) return;

            var searchInput = document.querySelector('.js-matiere-search');
            var pageSizeSelect = document.querySelector('.js-matiere-page-size');
            var pagination = document.querySelector('.js-matiere-pagination');
            var summary = document.querySelector('.js-matiere-summary');
            var emptyState = document.querySelector('.js-matiere-empty');
            var pagerWrap = document.querySelector('.js-matiere-pager-wrap');

            var currentPage = 1;

            function pageSize() {
                var value = pageSizeSelect ? pageSizeSelect.value : '9';
                return value === 'all' ? Infinity : parseInt(value, 10);
            }

            function render() {
                var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
                var filtered = items.filter(function (item) {
                    return !query || item.dataset.search.indexOf(query) !== -1;
                });

                var size = pageSize();
                var total = filtered.length;
                var totalPages = Math.max(1, Math.ceil(total / size));
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                var start = size === Infinity ? 0 : (currentPage - 1) * size;
                var end = size === Infinity ? total : start + size;

                // .d-flex (Bootstrap) sets display:flex !important on these items, so a plain
                // inline style can't hide them: force it with !important too, via setProperty.
                items.forEach(function (item) { item.style.setProperty('display', 'none', 'important'); });
                filtered.slice(start, end).forEach(function (item) { item.style.removeProperty('display'); });

                if (emptyState) emptyState.style.display = total === 0 ? '' : 'none';
                if (pagerWrap) pagerWrap.style.display = total === 0 ? 'none' : '';

                if (summary) {
                    summary.textContent = total === 0
                        ? ''
                        : 'Affichage de ' + (start + 1) + ' à ' + Math.min(end, total) + ' sur ' + total + ' matière(s)';
                }

                renderPagination(totalPages);
            }

            function renderPagination(totalPages) {
                if (!pagination) return;
                pagination.innerHTML = '';

                if (totalPages <= 1) return;

                function addItem(label, page, opts) {
                    opts = opts || {};
                    var li = document.createElement('li');
                    li.className = 'page-item' + (opts.active ? ' active' : '') + (opts.disabled ? ' disabled' : '');
                    var a = document.createElement('a');
                    a.href = '#';
                    a.className = 'page-link';
                    a.textContent = label;
                    if (!opts.disabled && !opts.active) {
                        a.addEventListener('click', function (e) {
                            e.preventDefault();
                            currentPage = page;
                            render();
                        });
                    } else {
                        a.addEventListener('click', function (e) { e.preventDefault(); });
                    }
                    li.appendChild(a);
                    pagination.appendChild(li);
                }

                addItem('«', currentPage - 1, { disabled: currentPage === 1 });
                for (var p = 1; p <= totalPages; p++) {
                    addItem(String(p), p, { active: p === currentPage });
                }
                addItem('»', currentPage + 1, { disabled: currentPage === totalPages });
            }

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    currentPage = 1;
                    render();
                });
            }
            if (pageSizeSelect) {
                pageSizeSelect.addEventListener('change', function () {
                    currentPage = 1;
                    render();
                });
            }

            render();
        })();
    </script>
@endsection
