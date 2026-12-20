@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('salaires.index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        <i class="fa fa-money-check-alt mr-2"></i>{{ $professeur->nom }} {{ $professeur->prenom }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('salaires.index') }}">Salaires</a></li>
                        <li class="breadcrumb-item">{{ $professeur->nom }}</li>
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
        @endif

        @php
            $estVacataire = $professeur->type === 'vacataire';
            $couleurType = $estVacataire ? 'secondary' : 'primary';
            $initiales = strtoupper(mb_substr($professeur->prenom ?? '', 0, 1) . mb_substr($professeur->nom ?? '', 0, 1)) ?: '?';
        @endphp

        <div class="row">
            <div class="col-lg-5">
                <div class="block block-rounded">
                    <div class="block-content block-content-full d-flex align-items-center">
                        <div class="item item-circle bg-{{ $couleurType }} text-white font-size-h4 font-w700 flex-shrink-0 mr-3">
                            {{ $initiales }}
                        </div>
                        <div>
                            <div class="font-size-h5 font-w600">{{ $professeur->nom }} {{ $professeur->prenom }}</div>
                            <span class="badge badge-{{ $couleurType }}">{{ $estVacataire ? 'Vacataire' : 'Permanent' }}</span>
                        </div>
                    </div>

                    <div class="block-content block-content-full border-top bg-body-light">
                        <h3 class="block-title mb-0"><i class="fa fa-money-bill-wave mr-1 text-muted"></i>Salaire</h3>
                    </div>

                    <div class="block-content">
                        @if ($canEditSalaire)
                            <form method="post" action="{{ route('salaires.update', $professeur) }}">
                                @csrf
                                @method('put')
                                <div class="form-group">
                                    <label for="type">Type</label>
                                    <select name="type" id="type" class="form-control">
                                        <option value="permanent" @selected(!$estVacataire)>Permanent</option>
                                        <option value="vacataire" @selected($estVacataire)>Vacataire</option>
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label for="montant_salaire" id="montant-label">
                                        {{ $estVacataire ? 'Taux horaire' : 'Salaire brut mensuel' }}
                                    </label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" name="montant_salaire" id="montant_salaire"
                                            class="form-control form-control-lg" value="{{ $professeur->montant_salaire }}" placeholder="0">
                                        <div class="input-group-append">
                                            <span class="input-group-text">FCFA</span>
                                        </div>
                                    </div>
                                </div>
                                <div id="charges-famille-champs" @if ($estVacataire) style="display: none;" @endif>
                                    @include('comptabilite.salaires.partials.charges-famille', ['payee' => $professeur, 'editable' => true])
                                </div>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save mr-1"></i>Enregistrer
                                </button>
                            </form>
                            <script>
                                document.addEventListener('DOMContentLoaded', function () {
                                    jQuery(function ($) {
                                        $('#type').on('change', function () {
                                            $('#montant-label').text(
                                                $(this).val() === 'vacataire' ? 'Taux horaire' : 'Salaire brut mensuel'
                                            );
                                            $('#charges-famille-champs').toggle($(this).val() !== 'vacataire');
                                        });
                                    });
                                });
                            </script>
                        @else
                            <dl class="mb-0">
                                <dt class="font-size-h2 font-w700 mb-0">
                                    {{ number_format($professeur->montant_salaire ?? 0, 0, ',', ' ') }}
                                    <span class="font-size-base font-w400 text-muted">FCFA</span>
                                </dt>
                                <dd class="text-muted mb-0">{{ $estVacataire ? 'Taux horaire' : 'Salaire brut mensuel' }}</dd>
                            </dl>
                            @unless ($estVacataire)
                                @include('comptabilite.salaires.partials.charges-famille', ['payee' => $professeur, 'editable' => false])
                            @endunless
                        @endif
                    </div>
                </div>

                @if (!$estVacataire && $detailFiscal)
                    @include('comptabilite.salaires.partials.detail-fiscal')
                @endif

                @if ($estVacataire)
                    <div class="block block-rounded">
                        <div class="block-content block-content-full border-bottom bg-body-light">
                            <h3 class="block-title mb-0"><i class="fa fa-calculator mr-1 text-muted"></i>Estimation de salaire</h3>
                        </div>
                        <div class="block-content">
                            <div class="row text-center">
                                <div class="col-6">
                                    <dl class="mb-0">
                                        <dt class="font-size-h4 font-w700 mb-0">{{ number_format($professeur->estimation_salaire_hebdomadaire ?? 0, 0, ',', ' ') }}</dt>
                                        <dd class="text-muted mb-0 font-size-sm">FCFA / semaine</dd>
                                    </dl>
                                </div>
                                <div class="col-6">
                                    <dl class="mb-0">
                                        <dt class="font-size-h4 font-w700 mb-0">{{ number_format($professeur->estimation_salaire_mensuelle ?? 0, 0, ',', ' ') }}</dt>
                                        <dd class="text-muted mb-0 font-size-sm">FCFA / mois (estimation)</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($estVacataire && $bilanPointage)
                    <div class="block block-rounded">
                        <div class="block-content block-content-full border-bottom bg-body-light">
                            <h3 class="block-title mb-0"><i class="fa fa-clipboard-check mr-1 text-muted"></i>Pointage du mois en cours</h3>
                        </div>
                        <div class="block-content">
                            <div class="row text-center">
                                <div class="col-4">
                                    <dl class="mb-0">
                                        <dt class="font-size-h4 font-w700 text-success mb-0">{{ number_format($bilanPointage['heures_validees_present'], 1) }}h</dt>
                                        <dd class="text-muted mb-0 font-size-sm">Heures effectuées</dd>
                                    </dl>
                                </div>
                                <div class="col-4">
                                    <dl class="mb-0">
                                        <dt class="font-size-h4 font-w700 text-warning mb-0">{{ number_format($bilanPointage['heures_en_attente'], 1) }}h</dt>
                                        <dd class="text-muted mb-0 font-size-sm">En attente</dd>
                                    </dl>
                                </div>
                                <div class="col-4">
                                    <dl class="mb-0">
                                        <dt class="font-size-h4 font-w700 text-primary mb-0">{{ number_format($bilanPointage['salaire_calcule'], 0, ',', ' ') }}</dt>
                                        <dd class="text-muted mb-0 font-size-sm">FCFA (sur pointage)</dd>
                                    </dl>
                                </div>
                            </div>
                            <div class="text-center mt-3">
                                <a href="{{ route('pointage.bilan', $professeur) }}" class="btn btn-sm btn-alt-info">
                                    <i class="fa fa-chart-bar mr-1"></i>Voir le bilan complet
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                @include('comptabilite.salaires._historique', ['historique' => $historique, 'montrerType' => true])
            </div>

            <div class="col-lg-7">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Bilan des heures d'enseignement</h3>
                    </div>
                    <div class="block-content">
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <div class="font-size-sm text-muted">Heures / semaine</div>
                                <div class="font-size-h4 font-w700">{{ number_format($professeur->heures_hebdomadaires, 1, ',', ' ') }} h</div>
                            </div>
                            <div class="col-4">
                                <div class="font-size-sm text-muted">Heures / mois</div>
                                <div class="font-size-h4 font-w700">{{ number_format($heuresMoisPrevues, 1, ',', ' ') }} h</div>
                            </div>
                            <div class="col-4">
                                <div class="font-size-sm text-muted">Classes</div>
                                <div class="font-size-h4 font-w700">{{ $parClasse->count() }}</div>
                            </div>
                        </div>

                        @if ($parClasse->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-bordered table-vcenter mb-0 table-app-grid">
                                    <thead>
                                        <tr>
                                            <th>Classe / Cours</th>
                                            <th class="text-center" style="width: 140px;">Heures/semaine</th>
                                            <th class="text-center" style="width: 140px;">Heures/mois</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($parClasse as $bloc)
                                            <tr class="bg-body-light">
                                                <td colspan="3" class="font-w600">
                                                    {{ $bloc['classe']->nom ?? 'Classe' }}
                                                    <span class="float-right font-w400 font-size-sm text-muted">
                                                        {{ number_format($bloc['heures_semaine'], 1, ',', ' ') }} h/semaine
                                                        · {{ number_format($bloc['heures_mois'], 1, ',', ' ') }} h/mois
                                                    </span>
                                                </td>
                                            </tr>
                                            @foreach ($bloc['cours'] as $c)
                                                <tr>
                                                    <td class="pl-4 text-muted">{{ $c['matiere']->intitule ?? '—' }}</td>
                                                    <td class="text-center">{{ number_format($c['heures_semaine'], 1, ',', ' ') }} h</td>
                                                    <td class="text-center">{{ number_format($c['heures_mois'], 1, ',', ' ') }} h</td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">Aucun cours assigné.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
