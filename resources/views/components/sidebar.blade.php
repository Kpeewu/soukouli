<nav id="sidebar" aria-label="Main Navigation">
    <!-- Side Header -->
    <div class="content-header bg-white-5">
        <!-- Logo -->
        <a class="font-w600 text-dual d-flex align-items-center" href="{{ route('dashboard') }}">
            <span class="smini-visible">
                <img src="{{ $schoolSettings['school_logo_url'] ?? asset('assets/images/logo.png') }}" alt=""
                    style="height: 28px; width: auto;">
            </span>
            <span class="smini-hide d-flex align-items-center font-size-h5 tracking-wider">
                <img src="{{ $schoolSettings['school_logo_url'] ?? asset('assets/images/logo.png') }}" alt=""
                    class="mr-2" style="height: 32px; width: auto;">
                {{ $schoolSettings['school_name'] ?? 'Soukouli' }}
            </span>
        </a>
        <!-- END Logo -->

        <!-- Extra -->
        <div>
            <!-- Close Sidebar, Visible only on mobile screens -->
            <a class="d-lg-none btn btn-sm btn-dual ml-1" data-toggle="layout" data-action="sidebar_close"
                href="javascript:void(0)">
                <i class="fa fa-fw fa-times"></i>
            </a>
            <!-- END Close Sidebar -->
        </div>
        <!-- END Extra -->
    </div>
    <!-- END Side Header -->

    <!-- Sidebar Scrolling -->
    <div class="js-sidebar-scroll">
        <!-- Side Navigation -->
        <div class="content-side">
            <ul class="nav-main">
                <li class="nav-main-item">
                    <a class="nav-main-link" href="{{ route('dashboard') }}">
                        <i class="nav-main-link-icon si si-speedometer"></i>
                        <span class="nav-main-link-name">Tableau de bord</span>
                    </a>
                </li>

                @if(auth()->user() && app(\App\Services\AttestationEmploiService::class)->estEligible(auth()->user()))
                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('attestations-emploi.*') ? 'active' : '' }}" href="{{ route('attestations-emploi.index') }}">
                            <i class="nav-main-link-icon fa fa-file-signature"></i>
                            <span class="nav-main-link-name">Mes attestations</span>
                        </a>
                    </li>
                @endif

                @if(isset($isProfesseur) && $isProfesseur)
                    {{-- ============================================= --}}
                    {{-- MENU PROFESSEUR - Acces limite aux notes --}}
                    {{-- ============================================= --}}

                    <li class="nav-main-heading">Mes Cours</li>

                    @if(isset($professeurCours) && $professeurCours->count() > 0)
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('classe.overview') }}">
                                <i class="nav-main-link-icon si si-puzzle"></i>
                                <span class="nav-main-link-name">Mes classes</span>
                            </a>
                        </li>
                    @endif

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('emploi_du_temps.mine') }}">
                            <i class="nav-main-link-icon si si-clock"></i>
                            <span class="nav-main-link-name">Mon emploi du temps</span>
                        </a>
                    </li>

                    @if(auth()->user()->professeur && auth()->user()->professeur->type === \App\Models\Professeur::TYPE_VACATAIRE)
                        <li class="nav-main-heading">Pointage</li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('pointage.saisie', auth()->user()->professeur) }}">
                                <i class="nav-main-link-icon fa fa-clipboard-check"></i>
                                <span class="nav-main-link-name">Mon pointage</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('pointage.bilan', auth()->user()->professeur) }}">
                                <i class="nav-main-link-icon fa fa-chart-bar"></i>
                                <span class="nav-main-link-name">Mon bilan mensuel</span>
                            </a>
                        </li>
                    @endif

                    <li class="nav-main-heading">Devoirs de maison</li>
                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('devoir_maison.create') ? 'active' : '' }}" href="{{ route('devoir_maison.create') }}">
                            <i class="nav-main-link-icon fa fa-plus-circle"></i>
                            <span class="nav-main-link-name">Nouveau devoir de maison</span>
                        </a>
                    </li>
                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('devoir_maison.index', 'devoir_maison.edit') ? 'active' : '' }}" href="{{ route('devoir_maison.index') }}">
                            <i class="nav-main-link-icon fa fa-book-open"></i>
                            <span class="nav-main-link-name">Mes devoirs de maison</span>
                        </a>
                    </li>

                    <li class="nav-main-heading">Saisie des Notes</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('interrogation.overview') }}">
                            <i class="nav-main-link-icon si si-pencil"></i>
                            <span class="nav-main-link-name">Nouvelle interrogation</span>
                        </a>
                    </li>
                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('view_interrogation.overview') }}">
                            <i class="nav-main-link-icon si si-eye"></i>
                            <span class="nav-main-link-name">Voir les interrogations</span>
                        </a>
                    </li>

                    {{-- Devoirs/compositions : creation reservee au secretaire, le professeur ne
                    peut que consulter et saisir les notes de ceux deja crees pour ses cours. --}}
                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('view_devoir.overview') }}">
                            <i class="nav-main-link-icon si si-note"></i>
                            <span class="nav-main-link-name">Devoirs / Compositions</span>
                        </a>
                    </li>

                @elseif(auth()->user() && auth()->user()->isEleve())
                    {{-- ============================================= --}}
                    {{-- MENU ELEVE - Espace personnel uniquement --}}
                    {{-- ============================================= --}}

                    <li class="nav-main-heading">Mon espace</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('espace-eleve.emploi-du-temps') ? 'active' : '' }}" href="{{ route('espace-eleve.emploi-du-temps') }}">
                            <i class="nav-main-link-icon fa fa-calendar-alt"></i>
                            <span class="nav-main-link-name">Mon emploi du temps</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('espace-eleve.notes') ? 'active' : '' }}" href="{{ route('espace-eleve.notes') }}">
                            <i class="nav-main-link-icon si si-note"></i>
                            <span class="nav-main-link-name">Mes notes</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('espace-eleve.devoirs-maison') ? 'active' : '' }}" href="{{ route('espace-eleve.devoirs-maison') }}">
                            <i class="nav-main-link-icon fa fa-book-open"></i>
                            <span class="nav-main-link-name">Mes devoirs de maison</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('espace-eleve.index') }}#mes-bulletins">
                            <i class="nav-main-link-icon fa fa-file-pdf"></i>
                            <span class="nav-main-link-name">Mes bulletins</span>
                        </a>
                    </li>

                @elseif(auth()->user() && auth()->user()->isParent())
                    {{-- ============================================= --}}
                    {{-- MENU PARENT - Espace de ses enfants uniquement --}}
                    {{-- ============================================= --}}

                    <li class="nav-main-heading">Mes enfants</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link {{ request()->routeIs('espace-parent.index') ? 'active' : '' }}" href="{{ route('espace-parent.index') }}">
                            <i class="nav-main-link-icon fa fa-users"></i>
                            <span class="nav-main-link-name">Vue d'ensemble</span>
                        </a>
                    </li>

                    @foreach (auth()->user()->enfants()->orderBy('prenom')->get() as $enfantMenu)
                        @php $enfantCourant = request()->route('eleve') instanceof \App\Models\Eleve && request()->route('eleve')->id === $enfantMenu->id; @endphp
                        <li class="nav-main-item {{ $enfantCourant ? 'open' : '' }}">
                            <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="{{ $enfantCourant ? 'true' : 'false' }}" href="#">
                                <i class="nav-main-link-icon fa fa-user-graduate"></i>
                                <span class="nav-main-link-name">{{ $enfantMenu->prenom }}</span>
                            </a>
                            <ul class="nav-main-submenu">
                                <li class="nav-main-item">
                                    <a class="nav-main-link {{ $enfantCourant && request()->routeIs('espace-parent.enfant') ? 'active' : '' }}" href="{{ route('espace-parent.enfant', $enfantMenu) }}">
                                        <span class="nav-main-link-name">Accueil</span>
                                    </a>
                                </li>
                                <li class="nav-main-item">
                                    <a class="nav-main-link {{ $enfantCourant && request()->routeIs('espace-parent.emploi-du-temps') ? 'active' : '' }}" href="{{ route('espace-parent.emploi-du-temps', $enfantMenu) }}">
                                        <span class="nav-main-link-name">Emploi du temps</span>
                                    </a>
                                </li>
                                <li class="nav-main-item">
                                    <a class="nav-main-link {{ $enfantCourant && request()->routeIs('espace-parent.notes') ? 'active' : '' }}" href="{{ route('espace-parent.notes', $enfantMenu) }}">
                                        <span class="nav-main-link-name">Notes</span>
                                    </a>
                                </li>
                                <li class="nav-main-item">
                                    <a class="nav-main-link {{ $enfantCourant && request()->routeIs('espace-parent.devoirs-maison') ? 'active' : '' }}" href="{{ route('espace-parent.devoirs-maison', $enfantMenu) }}">
                                        <span class="nav-main-link-name">Devoirs de maison</span>
                                    </a>
                                </li>
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('espace-parent.enfant', $enfantMenu) }}#mes-bulletins">
                                        <span class="nav-main-link-name">Bulletins</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endforeach

                @elseif(auth()->user() && auth()->user()->isSurveillant())
                    {{-- ============================================= --}}
                    {{-- MENU SURVEILLANT - Acces limite a l'assiduite --}}
                    {{-- ============================================= --}}

                    <li class="nav-main-heading">Nos classes</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('classe.overview') }}">
                            <i class="nav-main-link-icon fa fa-chalkboard-teacher"></i>
                            <span class="nav-main-link-name">Classes</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('users.index') }}">
                            <i class="nav-main-link-icon fa fa-users-cog"></i>
                            <span class="nav-main-link-name">Comptes utilisateurs</span>
                        </a>
                    </li>

                @else
                    {{-- ============================================= --}}
                    {{-- MENU ADMIN / DIRECTEUR - Acces complet --}}
                    {{-- ============================================= --}}

                    @if((isset($isAdmin) && $isAdmin) || (auth()->user() && (auth()->user()->isDirecteur() || auth()->user()->isSecretaire())))
                        {{-- Menu Administration pour Admin --}}
                        <li class="nav-main-heading">Administration Systeme</li>

                        <li class="nav-main-item">
                            <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                                aria-expanded="false" href="#">
                                <i class="nav-main-link-icon fa fa-cogs"></i>
                                <span class="nav-main-link-name">Gestion Systeme</span>
                            </a>
                            <ul class="nav-main-submenu">
                                @if((isset($isAdmin) && $isAdmin) || (auth()->user() && auth()->user()->hasRole('directeur_general')))
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('cycles.index') }}">
                                            <i class="nav-main-link-icon fa fa-sitemap"></i>
                                            <span class="nav-main-link-name">Cycles</span>
                                        </a>
                                    </li>
                                @endif
                                @if(auth()->user() && auth()->user()->isDirecteur())
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('promotions.index') }}">
                                            <i class="nav-main-link-icon fa fa-layer-group"></i>
                                            <span class="nav-main-link-name">Promotions</span>
                                        </a>
                                    </li>
                                @endif
                                @if((isset($isAdmin) && $isAdmin) || (auth()->user() && auth()->user()->can('access-users-area')))
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('users.index') }}">
                                            <i class="nav-main-link-icon fa fa-users-cog"></i>
                                            <span class="nav-main-link-name">Utilisateurs</span>
                                        </a>
                                    </li>
                                @endif
                                @if((isset($isAdmin) && $isAdmin) || (auth()->user() && auth()->user()->hasRole('directeur_general')))
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('annees-scolaires.index') }}">
                                            <i class="nav-main-link-icon fa fa-calendar-alt"></i>
                                            <span class="nav-main-link-name">Générer année suivante</span>
                                        </a>
                                    </li>
                                @endif
                                @if(auth()->user() && auth()->user()->hasRole(['directeur_general', 'secretaire_general']))
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('settings.index') }}">
                                            <i class="nav-main-link-icon fa fa-cog"></i>
                                            <span class="nav-main-link-name">Paramètres de l'établissement</span>
                                        </a>
                                    </li>
                                @endif
                                @if(isset($isAdmin) && $isAdmin)
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('logs.index') }}">
                                            <i class="nav-main-link-icon fa fa-bug"></i>
                                            <span class="nav-main-link-name">Logs &amp; Erreurs</span>
                                        </a>
                                    </li>
                                    <li class="nav-main-item">
                                        <a class="nav-main-link" href="{{ route('crons.index') }}">
                                            <i class="nav-main-link-icon fa fa-clock"></i>
                                            <span class="nav-main-link-name">Tâches planifiées</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if(auth()->user() && auth()->user()->isSecretaire())
                        <li class="nav-main-item">
                            <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                                aria-expanded="false" href="#">
                                <i class="nav-main-link-icon fa fa-file-alt"></i>
                                <span class="nav-main-link-name">Configuration bulletins</span>
                            </a>
                            <ul class="nav-main-submenu">
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('bulletin-config.index') }}">
                                        <i class="nav-main-link-icon fa fa-sort-amount-down"></i>
                                        <span class="nav-main-link-name">Ordre des matières</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if(auth()->user() && auth()->user()->isDirecteur())
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('passage.index') }}">
                                <i class="nav-main-link-icon fa fa-arrow-up"></i>
                                <span class="nav-main-link-name">Passage année supérieure</span>
                            </a>
                        </li>
                    @endif

                @unless(isset($isAdmin) && $isAdmin)
                    {{-- Menu Examens Officiels --}}
                    <li class="nav-main-heading">Examens Officiels</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                            aria-expanded="false" href="#">
                            <i class="nav-main-link-icon fa fa-graduation-cap"></i>
                            <span class="nav-main-link-name">Examens</span>
                        </a>
                        <ul class="nav-main-submenu">
                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('sessions.index') }}">
                                    <i class="nav-main-link-icon fa fa-calendar-check"></i>
                                    <span class="nav-main-link-name">Sessions d'examen</span>
                                </a>
                            </li>
                            @if(auth()->user() && auth()->user()->hasRole('directeur_general'))
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('examens-officiels.index') }}">
                                        <i class="nav-main-link-icon fa fa-certificate"></i>
                                        <span class="nav-main-link-name">Examens Officiels</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </li>

                    <!----- Matieres et Cours ------>

                    <li class="nav-main-heading">Matieres et Cours</li>

                    <!---- Matieres ---->

                    <li class="nav-main-item">
                        <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                            aria-expanded="false" href="#">
                            <i class="nav-main-link-icon si si-layers"></i>
                            <span class="nav-main-link-name">Matieres</span>
                        </a>
                        <ul class="nav-main-submenu">
                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('matiere.index') }}">
                                    <i class="nav-main-link-icon fa fa-book"></i>
                                    <span class="nav-main-link-name">Liste des matières</span>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!------ Cours ------>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('cours.overview') }}">
                            <i class="nav-main-link-icon si si-puzzle"></i>
                            <span class="nav-main-link-name">Cours</span>
                        </a>
                    </li>

                    @if(auth()->user() && (auth()->user()->isDirecteur() || auth()->user()->isSecretaire()))
                        <li class="nav-main-heading">Emploi du temps</li>

                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('grille_horaire.overview') }}">
                                <i class="nav-main-link-icon si si-clock"></i>
                                <span class="nav-main-link-name">Configuration des grilles horaires</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('emploi_du_temps.overview') }}">
                                <i class="nav-main-link-icon fa fa-calendar-alt"></i>
                                <span class="nav-main-link-name">Emplois du temps des classes</span>
                            </a>
                        </li>
                    @endif



                    <!----- Evaluations ------>


                    <li class="nav-main-heading">Evaluations</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                            aria-expanded="false" href="#">
                            <i class="nav-main-link-icon si si-note"></i>
                            <span class="nav-main-link-name">Evaluations</span>
                        </a>
                        <ul class="nav-main-submenu">


                            <!---- Devoirs (creation reservee aux secretaires de cycle) ---->

                            @if(auth()->user() && auth()->user()->getSecretaireCycle())
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('devoir.overview') }}">
                                        <i class="nav-main-link-icon si si-pencil"></i>
                                        <span class="nav-main-link-name">Nouveau devoir/composition</span>
                                    </a>
                                </li>
                            @endif



                            <!---- Interrogations (creation reservee aux secretaires de cycle) ---->

                            @if(auth()->user() && auth()->user()->getSecretaireCycle())
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('interrogation.overview') }}">
                                        <i class="nav-main-link-icon si si-pencil"></i>
                                        <span class="nav-main-link-name">Nouvelle interrogation</span>
                                    </a>
                                </li>
                            @endif


                            <!---- Voir Devoirs ---->

                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('view_devoir.overview') }}">
                                    <i class="nav-main-link-icon si si-eye"></i>
                                    <span class="nav-main-link-name">Voir les devoirs/compositions</span>
                                </a>
                            </li>




                            <!---- Voir Interrogations ---->

                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('view_interrogation.overview') }}">
                                    <i class="nav-main-link-icon si si-eye"></i>
                                    <span class="nav-main-link-name">Voir les interrogations</span>
                                </a>
                            </li>


                        </ul>
                    </li>





                    <!----- Classes ------>

                    <li class="nav-main-heading">Nos classes</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('classe.overview') }}">
                            <i class="nav-main-link-icon fa fa-chalkboard-teacher"></i>
                            <span class="nav-main-link-name">Classes</span>
                        </a>
                    </li>

                    <!----- Inscription (reservee aux secretaires) ------>

                    @if(auth()->user() && auth()->user()->isSecretaire())
                        <li class="nav-main-heading">Inscription</li>

                        <li class="nav-main-item">
                            <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                                aria-expanded="false" href="#">
                                <i class="nav-main-link-icon fa fa-user-plus"></i>
                                <span class="nav-main-link-name">Admission</span>
                            </a>
                            <ul class="nav-main-submenu">
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('eleve.create') }}">
                                        <span class="nav-main-link-name">Inscrire un eleve</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif



                    <li class="nav-main-heading">Equipe</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                            aria-expanded="false" href="#">
                            <i class="nav-main-link-icon fa fa-users"></i>
                            <span class="nav-main-link-name">Equipe enseignante</span>
                        </a>
                        <ul class="nav-main-submenu">
                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('professeur.index') }}">
                                    <span class="nav-main-link-name">Gerer les enseignants</span>
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- Directeurs/secretaires y accedent via "Administration Systeme" --}}
                    @if(auth()->user() && auth()->user()->isComptable() && !auth()->user()->isDirecteur() && !auth()->user()->isSecretaire())
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('users.index') }}">
                                <i class="nav-main-link-icon fa fa-users-cog"></i>
                                <span class="nav-main-link-name">Comptes utilisateurs</span>
                            </a>
                        </li>
                    @endif

                    @if(auth()->user() && (auth()->user()->isComptable() || auth()->user()->isSecretaire() || auth()->user()->isDirecteur()))
                        <li class="nav-main-heading">Pointage</li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('pointage.index') }}">
                                <i class="nav-main-link-icon fa fa-clipboard-check"></i>
                                <span class="nav-main-link-name">Pointage des vacataires</span>
                            </a>
                        </li>
                    @endif
                @endunless

                    {{-- ============================================= --}}
                    {{-- MENU COMPTABILITE --}}
                    {{-- ============================================= --}}

                @unless(isset($isAdmin) && $isAdmin)
                    <li class="nav-main-heading">Comptabilite</li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('comptabilite.dashboard') }}">
                            <i class="nav-main-link-icon fa fa-chart-line"></i>
                            <span class="nav-main-link-name">Tableau de bord</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('comptabilite.eleves') }}">
                            <i class="nav-main-link-icon fa fa-users"></i>
                            <span class="nav-main-link-name">Paiements eleves</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('recus.index') }}">
                            <i class="nav-main-link-icon fa fa-receipt"></i>
                            <span class="nav-main-link-name">Recus</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('comptabilite.rapports') }}">
                            <i class="nav-main-link-icon fa fa-file-invoice-dollar"></i>
                            <span class="nav-main-link-name">Rapports</span>
                        </a>
                    </li>

                    <li class="nav-main-item">
                        <a class="nav-main-link" href="{{ route('salaires.index') }}">
                            <i class="nav-main-link-icon fa fa-money-check-alt"></i>
                            <span class="nav-main-link-name">Gestion des salaires</span>
                        </a>
                    </li>

                    @if (auth()->user() && (auth()->user()->isComptable() || auth()->user()->isDirecteur()))
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('echeancier.index') }}">
                                <i class="nav-main-link-icon fa fa-calendar-check"></i>
                                <span class="nav-main-link-name">Échéancier des salaires</span>
                            </a>
                        </li>
                    @endif
                @endunless

                    @if(auth()->user() && auth()->user()->hasRole(['directeur_general', 'comptable_general']))
                        <li class="nav-main-item">
                            <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                                aria-expanded="false" href="#">
                                <i class="nav-main-link-icon fa fa-cogs"></i>
                                <span class="nav-main-link-name">Configuration frais</span>
                            </a>
                            <ul class="nav-main-submenu">
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('types-frais.index') }}">
                                        <span class="nav-main-link-name">Types de frais</span>
                                    </a>
                                </li>
                                <li class="nav-main-item">
                                    <a class="nav-main-link" href="{{ route('configurations-frais.index') }}">
                                        <span class="nav-main-link-name">Tarifs par niveau</span>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('configurations-fiscales.index') }}">
                                <i class="nav-main-link-icon fa fa-file-invoice"></i>
                                <span class="nav-main-link-name">Configuration fiscale</span>
                            </a>
                        </li>
                    @endif

                @endif

            </ul>
        </div>
        <!-- END Side Navigation -->
    </div>
    <!-- END Sidebar Scrolling -->

    <!-- Sidebar Footer / Version -->
    {{-- #sidebar is position:fixed and its nav content (.js-sidebar-scroll) is the
         scrolling element, so a plain flow element here would land after the whole
         (long, role-based) menu and only be reachable by scrolling past it. Pin it
         to the bottom of the fixed sidebar viewport instead. --}}
    <div class="content-header bg-white-5 justify-content-center" id="sidebar-version-footer">
        <button type="button" class="btn btn-sm btn-dual" data-toggle="modal" data-target="#changelog-modal">
            <span class="smini-visible"><i class="fa fa-fw fa-code-branch"></i></span>
            <span class="smini-hide badge badge-secondary">
                v{{ $schoolSettings['system_version'] ?? '1.0' }}
            </span>
        </button>
    </div>
    <!-- END Sidebar Footer / Version -->
    <style>
        #sidebar .js-sidebar-scroll {
            height: calc(100% - 8rem);
        }

        #sidebar-version-footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1;
        }
    </style>
</nav>
