@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('cours.index', $cours->classe)" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        {{ $cours->nom }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Cours</li>
                        <li class="breadcrumb-item">{{$cours->classe->nom }}</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="#">{{ $cours->matiere->intitule }}</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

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

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $cours->matiere->intitule }}</h3>
            </div>
            <div class="block-content pb-4">

                @unless ($canManage)
                    <div class="alert alert-info">
                        Consultation uniquement : seuls les secrétaires de cycle peuvent modifier ce cours.
                    </div>
                @endunless

                <form action="{{ route('cours.update', ['cours' => $cours]) }}" method="post">
                    @csrf
                    <div class="row">
                        <div class="form-group col-12 col-lg-6">
                            <label for="nom">Nom du cours</label>
                            <input type="text" class="form-control form-control-alt" id="nom" name="nom"
                                value="{{ $cours->nom }}" disabled />
                        </div>
                        <div class="form-group col-12 col-md-8 col-lg-4">
                            <label for="professeur_id">Professeur</label>
                            <select class="js-select2 form-control form-control-alt" id="professeur_id" name="professeur_id"
                                style="width: 100%;" data-placeholder="Choisissez un professeur"
                                @disabled(!$canManage)>
                                <option></option>
                                @foreach ($professeurs as $professeur)
                                    <option value="{{ $professeur->id }}"
                                        @selected($cours->professeur && $professeur->id === $cours->professeur->id)>
                                        {{ $professeur->nom }} {{ $professeur->prenom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-12 col-md-4 col-lg-2">
                            <label for="coefficient">Coefficient</label>
                            <input type="number" class="form-control form-control-alt" id="coefficient" name="coefficient"
                                placeholder="Coefficient" value="{{ $cours->coefficient }}" @disabled(!$canManage) />
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-12 col-md-6">
                            <label for="heures_semaine">Heures par semaine</label>
                            <input type="number" step="0.25" min="0" max="72"
                                class="form-control form-control-alt"
                                id="heures_semaine" name="heures_semaine"
                                value="{{ old('heures_semaine', $cours->heures_semaine) }}"
                                @disabled(!$canManage) />
                        </div>
                        <div class="form-group col-12 col-md-6">
                            <label for="heures_placees">Heures placées dans l'emploi du temps</label>
                            @php $heuresPlacees = (float) $cours->horaires->sum('heures'); @endphp
                            <input type="text" class="form-control form-control-alt" id="heures_placees" readonly
                                value="{{ number_format($heuresPlacees, 2) }} / {{ number_format($cours->heures_semaine, 2) }} h" />
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="d-block">Répartition par jour</label>
                        <div class="row">
                            @foreach (\App\Models\CoursHoraire::JOURS as $jour)
                                <div class="col-4 col-md-2 mb-2">
                                    <div class="border rounded text-center py-2">
                                        <small class="text-muted d-block">{{ ucfirst($jour) }}</small>
                                        <span class="font-w600">
                                            {{ number_format($cours->horaires->firstWhere('jour', $jour)->heures ?? 0, 2) }} h
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($canManage)
                        <div class="mt-4">
                            <button class="btn btn-success" type="submit">Enregistrer modifications</button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

    </div>
@endsection
