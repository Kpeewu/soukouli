<header id="page-header">
    <!-- Header Content -->
    <div class="content-header">
        <!-- Left Section -->
        <div class="d-flex align-items-center">
            <!-- Toggle Sidebar -->
            <!-- Layout API, functionality initialized in Template._uiApiLayout()-->
            <button type="button" class="btn btn-sm btn-dual mr-2 d-lg-none" data-toggle="layout"
                data-action="sidebar_toggle">
                <i class="fa fa-fw fa-bars"></i>
            </button>
            <!-- END Toggle Sidebar -->

            <!-- Toggle Mini Sidebar -->
            <!-- Layout API, functionality initialized in Template._uiApiLayout()-->
            <button type="button" class="btn btn-sm btn-dual mr-2 d-none d-lg-inline-block" data-toggle="layout"
                data-action="sidebar_mini_toggle">
                <i class="fa fa-fw fa-ellipsis-v"></i>
            </button>
            <!-- END Toggle Mini Sidebar -->


        </div>
        <!-- END Left Section -->

        <!-- Right Section -->
        <div class="d-flex align-items-center">

            @php
                $anneeActiveId = \App\Models\AnneeScolaire::getAnneeScolaireActive()?->id;
                $anneeReelleId = \App\Models\AnneeScolaire::getAnneeScolaire()?->id;
                $anneeReelleLabel = \App\Models\AnneeScolaire::getAnneeScolaire()?->annee;
            @endphp
            @unless (auth()->user()?->isEleve() || auth()->user()?->isParent())
            <div class="d-flex align-items-center">
                <select class="form-control" id="change-year">
                    @foreach ($anneesScolaires as $anneeScolaire)
                        <option value="{{ $anneeScolaire->hashid }}"@if ($anneeScolaire->id === $anneeActiveId) selected @endif>
                            {{ $anneeScolaire->annee }}</option>
                    @endforeach
                </select>
                @if ($anneeActiveId !== $anneeReelleId)
                    <span class="badge badge-warning ml-1" title="Année réelle en cours : {{ $anneeReelleLabel }}">
                        Consultation : année archivée
                    </span>
                @endif
            </div>
            @endunless



            <!-- User Dropdown -->
            <div class="dropdown d-inline-block ml-2">
                <button type="button" class="btn btn-sm btn-dual d-flex align-items-center"
                    id="page-header-user-dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <x-avatar :name="Auth::user()->nom . ' ' . Auth::user()->prenom" size="21" />
                    <span class="d-none d-sm-inline-block ml-2">{{ Auth::user()->nom }} {{ Auth::user()->prenom }}</span>
                    <i class="fa fa-fw fa-angle-down d-none d-sm-inline-block ml-1 mt-1"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-md dropdown-menu-right p-0 border-0"
                    aria-labelledby="page-header-user-dropdown">
                    <div class="p-3 text-center bg-primary-dark rounded-top">
                        <x-avatar :name="Auth::user()->nom . ' ' . Auth::user()->prenom" size="48" thumb />
                        <p class="mt-2 mb-0 text-white font-w500">{{ Auth::user()->nom }} {{ Auth::user()->prenom }}</p>
                        <p class="mb-0 text-white-50 font-size-sm">{{ Auth::user()->roleLabelAccorde() }}</p>
                    </div>
                    <div class="p-2">

                        <a class="dropdown-item d-flex align-items-center justify-content-between"
                            href="{{ route('profile.edit') }}">
                            <span class="font-size-sm font-w500">Mon profil</span>
                        </a>
                        <a class="dropdown-item d-flex align-items-center justify-content-between"
                            href="{{ route('parametres.index') }}">
                            <span class="font-size-sm font-w500"><i class="fa fa-fw fa-sliders-h mr-1"></i> Paramètres</span>
                        </a>
                        <a class="dropdown-item d-flex align-items-center justify-content-between" href="#"
                            id="tutoriel-bascule" data-actif="{{ Auth::user()->tutoriel_actif ? '1' : '0' }}">
                            <span class="font-size-sm font-w500"><i class="fa fa-fw fa-graduation-cap mr-1"></i> Tutoriel</span>
                            <span class="badge {{ Auth::user()->tutoriel_actif ? 'badge-success' : 'badge-secondary' }}" id="tutoriel-bascule-etat">
                                {{ Auth::user()->tutoriel_actif ? 'Activé' : 'Désactivé' }}
                            </span>
                        </a>
                        <div role="separator" class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ route('logout') }}"
                            onclick="event.preventDefault();
                                    document.getElementById('logout-form').submit();">
                            <i class="feather icon-power"></i> Déconnexion
                        </a>

                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </div>
                </div>
            </div>
            <!-- END User Dropdown -->

            <!-- Aide : rejoue la visite guidée de la page -->
            <button type="button" class="btn btn-sm btn-dual ml-2" id="tutoriel-aide"
                title="Guide de cette page" aria-label="Revoir le guide de cette page">
                <i class="fa fa-fw fa-question-circle"></i>
            </button>

            <!-- Notifications Dropdown -->
            @php($nbNotificationsNonLues = Auth::user()->unreadNotifications()->count())
            <div class="dropdown d-inline-block ml-2" id="cloche-notifications"
                data-url-recentes="{{ route('notifications.recentes') }}"
                data-url-tout-lire="{{ route('notifications.tout-lire') }}">
                <button type="button" class="btn btn-sm btn-dual position-relative" id="page-header-notifications-dropdown"
                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Notifications">
                    <i class="fa fa-fw fa-bell"></i>
                    <span class="badge badge-pill badge-danger position-absolute" id="cloche-notifications-badge"
                        style="top:-2px; right:-4px; font-size:.65rem;{{ $nbNotificationsNonLues ? '' : ' display:none;' }}">{{ $nbNotificationsNonLues > 99 ? '99+' : $nbNotificationsNonLues }}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right p-0 border-0 font-size-sm"
                    aria-labelledby="page-header-notifications-dropdown" style="min-width: 340px;">
                    <div class="p-2 bg-primary-dark rounded-top d-flex align-items-center justify-content-between">
                        <h5 class="dropdown-header text-uppercase text-white p-1 mb-0">Notifications</h5>
                        <button type="button" class="btn btn-sm btn-link text-white-75 p-1" id="cloche-notifications-tout-lire">
                            Tout marquer comme lu
                        </button>
                    </div>
                    <ul class="nav-items mb-0" id="cloche-notifications-liste" style="max-height: 360px; overflow-y: auto;">
                        <li class="text-center text-muted py-3">Chargement…</li>
                    </ul>
                    <div class="p-2 border-top">
                        <a class="btn btn-sm btn-light btn-block text-center" href="{{ route('notifications.index') }}">
                            <i class="fa fa-fw fa-list mr-1"></i> Voir toutes les notifications
                        </a>
                    </div>
                </div>
            </div>
            <!-- END Notifications Dropdown -->
        </div>
        <!-- END Right Section -->
    </div>
    <!-- END Header Content -->

    <!-- Header Loader -->
    <!-- Please check out the Loaders page under Components category to see examples of showing/hiding it -->
    <div id="page-header-loader" class="overlay-header bg-white">
        <div class="content-header">
            <div class="w-100 text-center">
                <i class="fa fa-fw fa-circle-notch fa-spin"></i>
            </div>
        </div>
    </div>
    <!-- END Header Loader -->
</header>
