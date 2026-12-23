@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('classe.overview')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        Liste des elèves de la classe de {{ $classe->nom }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Classes</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="">{{ $classe->nom }}</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>


    <div class="content">

        <!---- Copiez collez (il s'agit des alertes pour le retour d'actions)----->

        <x-identifiants-compte />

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

            <div class="block-header">
                <h3 class="block-title">Liste des élèves de la classe de {{ $classe->nom }}</h3>



                @if($canValidatePassage)
                    <form action="{{ route('eleve.passage', $classe) }}" method="post">
                        @csrf
                        <input type="text" id="listeEleves" class="eleves-selection" name="eleves" hidden />
                        <button id="passage-button" class="btn btn-sm btn-alt-secondary text-nowrap mr-1 selection-requise" disabled>
                            Valider le passage
                        </button>
                    </form>
                @endif

                @if($canChangerClasse && $classesMemePromotion->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-alt-primary text-nowrap mr-1 selection-requise" data-toggle="modal"
                        data-target="#changerClasseModal" disabled>
                        <i class="fa fa-exchange-alt mr-1"></i> Changer de classe
                    </button>

                    <div class="modal fade" id="changerClasseModal" tabindex="-1" role="dialog"
                        aria-labelledby="changerClasseModalLabel">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <form action="{{ route('eleves.changerClasse', $classe) }}" method="POST">
                                    @csrf
                                    <input type="hidden" class="eleves-selection" name="eleves" />
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="changerClasseModalLabel">Changer de classe</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong class="nb-eleves-selection">0</strong> élève(s) sélectionné(s).</p>
                                        <div class="form-group">
                                            <label for="classeCibleClasse">Nouvelle classe</label>
                                            <select class="form-control" id="classeCibleClasse" name="classe_cible_id" required>
                                                <option value="" disabled selected>Choisir une classe</option>
                                                @foreach ($classesMemePromotion as $classeCible)
                                                    <option value="{{ $classeCible->id }}">{{ $classeCible->nom }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <p class="text-muted font-size-sm mb-0">
                                            Les notes de devoir et de composition sont reportées dans la nouvelle classe.
                                        </p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-primary">Valider</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                @if($canChangerClasse && $classesAutresSeries->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-alt-primary text-nowrap mr-1 selection-requise" data-toggle="modal"
                        data-target="#changerSerieModal" disabled>
                        <i class="fa fa-code-branch mr-1"></i> Changer de série
                    </button>

                    <div class="modal fade" id="changerSerieModal" tabindex="-1" role="dialog"
                        aria-labelledby="changerSerieModalLabel">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <form action="{{ route('eleves.changerSerie', $classe) }}" method="POST"
                                    id="changerSerieForm">
                                    @csrf
                                    <input type="hidden" class="eleves-selection" name="eleves" />
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="changerSerieModalLabel">Changer de série</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong class="nb-eleves-selection">0</strong> élève(s) sélectionné(s).</p>
                                        <div class="form-group">
                                            <label for="classeCibleSerie">Nouvelle classe</label>
                                            <select class="form-control" id="classeCibleSerie" name="classe_cible_id" required>
                                                <option value="" disabled selected>Choisir une classe</option>
                                                @foreach ($classesAutresSeries as $serie => $classesSerie)
                                                    <optgroup label="{{ $serie }}">
                                                        @foreach ($classesSerie as $classeCible)
                                                            <option value="{{ $classeCible->id }}">{{ $classeCible->nom }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                        </div>

                                        <label>Notes déjà obtenues</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="notes" id="notesMigrer"
                                                value="migrer" required>
                                            <label class="form-check-label" for="notesMigrer">
                                                Migrer les notes vers la nouvelle série
                                            </label>
                                            <small class="form-text text-muted">
                                                Les notes des matières absentes de la nouvelle série ne pourront pas être migrées.
                                            </small>
                                        </div>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="radio" name="notes" id="notesAbandonner"
                                                value="abandonner" required>
                                            <label class="form-check-label" for="notesAbandonner">
                                                Abandonner les notes
                                            </label>
                                        </div>

                                        <div class="alert alert-danger mt-3 mb-0 d-none" id="alerteAbandonNotes">
                                            <i class="fa fa-exclamation-triangle mr-1"></i>
                                            Les élèves sélectionnés n'auront <strong>aucune note</strong> dans les
                                            trimestres déjà effectués dans leur nouvelle série. Leurs notes restent
                                            consultables dans l'ancienne série mais ne compteront plus dans leurs moyennes.
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-warning">Valider</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif


                @unless($isProfesseur)
                    <button type="button" class="btn btn-sm btn-alt-secondary text-nowrap mr-1" data-toggle="modal"
                        data-target="#exportFormatModal">
                        <i class="fa fa-file-export mr-1"></i> Exporter
                    </button>

                    <div class="modal fade" id="exportFormatModal" tabindex="-1" role="dialog"
                        aria-labelledby="exportFormatModalLabel">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <form action="{{ route('eleves.export', $classe) }}" method="GET">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="exportFormatModalLabel">Exporter la liste des élèves
                                        </h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Choisissez le format du fichier à exporter :</p>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="format" id="formatXlsx"
                                                value="xlsx" checked>
                                            <label class="form-check-label" for="formatXlsx">
                                                <i class="fa fa-file-excel mr-1"></i> Excel (.xlsx)
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="format" id="formatCsv"
                                                value="csv">
                                            <label class="form-check-label" for="formatCsv">
                                                <i class="fa fa-file-csv mr-1"></i> CSV (.csv)
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="format" id="formatOds"
                                                value="ods">
                                            <label class="form-check-label" for="formatOds">
                                                <i class="fa fa-file-alt mr-1"></i> OpenDocument (.ods)
                                            </label>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-success"><i
                                                class="fa fa-download mr-1"></i> Exporter</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endunless


                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-alt-secondary text-nowrap dropdown-toggle" id="dropdown-default-primary"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="si si-printer mr-1"></i> Imprimer
                    </button>
                    <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-default-primary">

                        <li class="nav-main-item">
                            <a class="nav-main-link" href="{{ route('listeDesEleves', $classe) }}">
                                <span class="nav-main-link-name"><i class="fa fa-list mr-2"></i> Liste des élèves</span>
                            </a>
                        </li>

                        @unless($isProfesseur)
                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('eleve.classe.info', $classe) }}">
                                    <span class="nav-main-link-name"><i class="fa fa-info-circle mr-2"></i>Fiches
                                        d'information</span>
                                </a>
                            </li>
                        @endunless

                        @if($canGenerateCartes)
                            <li class="nav-main-item">
                                <a class="nav-main-link" href="{{ route('classe.cartes-etudiantes', $classe) }}">
                                    <span class="nav-main-link-name"><i class="fa fa-id-card mr-2"></i>Cartes
                                        étudiantes</span>
                                </a>
                            </li>
                        @endif

                        @if($canGenerateBulletin)
                            <li class="nav-main-item">
                                <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                                    aria-expanded="false" href="#">
                                    <span class="nav-main-link-name"> <i class="fa fa-file-pdf mr-2"></i> Bulletins</span>
                                </a>
                                <ul class="nav-main-submenu">

                                    <!----- Génération des bulletins ------>

                                    @foreach ($classe->promotion->trimestres as $trimestre)
                                        <li class="nav-main-item">
                                            <a class="nav-main-link"
                                                href="{{ route('classe.bulletins', ['classe' => $classe, 'trimestre' => $trimestre]) }}">
                                                <span
                                                    class="nav-main-link-name">{{ substr($trimestre->intitule, 0, 11) }}</span>
                                            </a>
                                        </li>
                                    @endforeach

                                </ul>
                            </li>
                        @endif
                    </div>
                </div>

            </div>

            <div class="block-content">
                <div class="table-responsive">
                    <table id="classe-list"
                        class="table table-hover table-vcenter table-app js-dataTable-full-pagination">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 60px;">N°</th>
                                @if($canValidatePassage || $canChangerClasse)
                                    <th class="text-center" style="width: 40px;" data-orderable="false">
                                        <input type="checkbox" id="eleve-select-all"
                                            title="Tout sélectionner" onclick="event.stopPropagation()">
                                    </th>
                                @endif
                                <th class="text-center" style="width: 70px;" data-orderable="false">Photo</th>
                                <th>Nom Prénom</th>
                                <th class="text-center" style="width: 180px;">Date de naissance</th>
                                @unless($isProfesseur)
                                    <th class="text-center" style="width: 90px;" data-orderable="false">Actions</th>
                                @endunless
                                @if($canDeleteEleve)
                                    <th class="text-center" style="width: 90px;" data-orderable="false">Supprimer</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @if ($eleves)
                                @php
                                    $i = 1;
                                @endphp
                                @foreach ($eleves as $eleve)
                                    <tr>
                                        <td class="text-center text-muted">{{ $i++ }}</td>
                                        @if($canValidatePassage || $canChangerClasse)
                                            <td class="text-center">
                                                <input type="checkbox" class="eleve-select"
                                                    value="{{ $eleve->id }}">
                                            </td>
                                        @endif
                                        <td class="text-center">
                                            <x-avatar :name="$eleve->nom . ' ' . $eleve->prenom"
                                                :src="$eleve->photoUrl()" />
                                        </td>
                                        <td class="font-w600">{{ $eleve->nom }} {{ $eleve->prenom }}</td>
                                        <td class="text-center text-muted">{{ $eleve->date_naissance }}</td>


                                        @unless($isProfesseur)
                                            <td class="text-center">
                                                <div class="dropdown">
                                                    <button type="button" class="btn btn-sm btn-alt-secondary dropdown-toggle"
                                                        id="dropdown-default-primary" data-toggle="dropdown"
                                                        aria-haspopup="true" aria-expanded="false">
                                                        <i class="fa fa-bars"></i>
                                                    </button>
                                                    <div class="dropdown-menu font-size-sm"
                                                        aria-labelledby="dropdown-default-primary">

                                                        @if($canEditEleve)
                                                            <li class="nav-main-item">
                                                                <a class="nav-main-link"
                                                                    href="{{ route('eleve.edit', ['eleve' => $eleve, 'classe' => $classe]) }}">
                                                                    <span class="nav-main-link-name"><i
                                                                            class="fa fa-user-edit mr-2"></i>Modifier</span>
                                                                </a>
                                                            </li>
                                                        @endif

                                                        <li class="nav-main-item">
                                                            <a class="nav-main-link"
                                                                href="{{ route('eleve.info', $eleve) }}">
                                                                <span class="nav-main-link-name"><i
                                                                        class="fa fa-info-circle mr-2"></i>Informations</span>
                                                            </a>
                                                        </li>

                                                        <li class="nav-main-item">
                                                            <a class="nav-main-link"
                                                                href="{{ route('assiduite.index', ['eleve' => $eleve, 'classe' => $classe]) }}">
                                                                <span class="nav-main-link-name"><i
                                                                        class="fa fa-clock mr-2"></i>Assiduité</span>
                                                            </a>
                                                        </li>

                                                        @if($canGenerateCartes)
                                                            <li class="nav-main-item">
                                                                <a class="nav-main-link" target="_blank"
                                                                    href="{{ route('eleve.carte-etudiante', ['eleve' => $eleve, 'classe' => $classe]) }}">
                                                                    <span class="nav-main-link-name"><i
                                                                            class="fa fa-id-card mr-2"></i>Carte étudiante</span>
                                                                </a>
                                                            </li>
                                                        @endif

                                                        @if($canGenerateAttestation)
                                                            <li class="nav-main-item">
                                                                <a class="nav-main-link" target="_blank"
                                                                    href="{{ route('eleve.attestation', ['eleve' => $eleve, 'classe' => $classe]) }}">
                                                                    <span class="nav-main-link-name"><i
                                                                            class="fa fa-file-signature mr-2"></i>Attestation de scolarité</span>
                                                                </a>
                                                            </li>
                                                        @endif

                                                        @if($canGenerateBulletin)
                                                            <li class="nav-main-item">
                                                                <a class="nav-main-link nav-main-link-submenu"
                                                                    data-toggle="submenu" aria-haspopup="true"
                                                                    aria-expanded="false" href="#">
                                                                    <span class="nav-main-link-name"> <i
                                                                            class="fa fa-file-pdf mr-2"></i> Bulletins</span>
                                                                </a>
                                                                <ul class="nav-main-submenu">

                                                                    <!----- Gestion des groupes ------>

                                                                    @foreach ($classe->promotion->trimestres as $trimestre)
                                                                        <li class="nav-main-item">
                                                                            <a class="nav-main-link"
                                                                                href="{{ route('eleve.bulletin', ['eleve' => $eleve, 'classe' => $classe, 'trimestre' => $trimestre]) }}">
                                                                                <span
                                                                                    class="nav-main-link-name">{{ substr($trimestre->intitule, 0, 11) }}</span>
                                                                            </a>
                                                                        </li>
                                                                    @endforeach

                                                                </ul>
                                                            </li>
                                                        @endif

                                                    </div>
                                                </div>
                                            </td>
                                        @endunless



                                        @if($canDeleteEleve)
                                            <td class="text-center">
                                                <x-action-button :action="route('eleve.destroy', $eleve)" 
                                                    confirm="Voulez vous supprimer l'élève ?" />
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-center h4 p-3" colspan="6">Pas d'évaluations existantes !</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

        </div>


    </div>

@endsection
