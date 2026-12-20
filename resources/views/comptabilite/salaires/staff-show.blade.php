@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('salaires.index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        <i class="fa fa-money-check-alt mr-2"></i>{{ $staffUser->nom }} {{ $staffUser->prenom }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('salaires.index') }}">Salaires</a></li>
                        <li class="breadcrumb-item">{{ $staffUser->nom }}</li>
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
            $initiales = strtoupper(mb_substr($staffUser->prenom ?? '', 0, 1) . mb_substr($staffUser->nom ?? '', 0, 1)) ?: '?';
            $couleurRole = $staffUser->isDirecteur() ? 'primary'
                : ($staffUser->isComptable() ? 'success'
                : ($staffUser->isSecretaire() ? 'info'
                : ($staffUser->isSurveillant() ? 'warning' : 'dark')));
            $cyclesAccessibles = $staffUser->getAccessibleCycles();
            $cycleLabel = $cyclesAccessibles->count() === 1 ? $cyclesAccessibles->first()->nom : null;
        @endphp

        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="block block-rounded">
                    <div class="block-content block-content-full d-flex align-items-center">
                        <div class="item item-circle bg-{{ $couleurRole }} text-white font-size-h4 font-w700 flex-shrink-0 mr-3">
                            {{ $initiales }}
                        </div>
                        <div>
                            <div class="font-size-h5 font-w600">{{ $staffUser->nom }} {{ $staffUser->prenom }}</div>
                            <span class="badge badge-{{ $couleurRole }}">{{ $staffUser->roleLabelAccorde() }}</span>
                            @if ($cycleLabel)
                                <span class="badge badge-light border text-muted ml-1">{{ $cycleLabel }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="block-content block-content-full border-top bg-body-light">
                        <h3 class="block-title mb-0"><i class="fa fa-money-bill-wave mr-1 text-muted"></i>Salaire</h3>
                    </div>
                    <div class="block-content">
                        @if ($canEditSalaire)
                            <form method="post" action="{{ route('salaires.staff.update', $staffUser) }}">
                                @csrf
                                @method('put')
                                <div class="form-group">
                                    <label for="montant_salaire">Salaire brut mensuel</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" name="montant_salaire" id="montant_salaire"
                                            class="form-control form-control-lg" value="{{ $staffUser->montant_salaire }}" placeholder="0">
                                        <div class="input-group-append">
                                            <span class="input-group-text">FCFA</span>
                                        </div>
                                    </div>
                                </div>
                                @include('comptabilite.salaires.partials.charges-famille', ['payee' => $staffUser, 'editable' => true])
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save mr-1"></i>Enregistrer
                                </button>
                            </form>
                        @else
                            <dl class="mb-0">
                                <dt class="font-size-h2 font-w700 mb-0">
                                    {{ number_format($staffUser->montant_salaire ?? 0, 0, ',', ' ') }}
                                    <span class="font-size-base font-w400 text-muted">FCFA</span>
                                </dt>
                                <dd class="text-muted mb-0">Salaire brut mensuel</dd>
                            </dl>
                            @include('comptabilite.salaires.partials.charges-famille', ['payee' => $staffUser, 'editable' => false])
                        @endif
                    </div>
                </div>

                @if ($detailFiscal)
                    @include('comptabilite.salaires.partials.detail-fiscal')
                @endif

                @include('comptabilite.salaires._historique', ['historique' => $historique, 'montrerType' => false])
            </div>
        </div>

    </div>
@endsection
