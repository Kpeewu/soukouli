@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('echeancier.index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        <i class="fa fa-calendar-check mr-2"></i>{{ $label }}
                    </h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('echeancier.index') }}">Échéancier</a></li>
                        <li class="breadcrumb-item">{{ $label }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">

        @if ($notification = Session::get('notification'))
            <div class="alert alert-{{ $notification['type'] === 'success' ? 'success' : 'danger' }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $notification['message'] }}</p>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-content block-content-full d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div>
                    <span class="badge badge-info">{{ $typeLabel }}</span>
                </div>
                <form method="GET" action="{{ route('echeancier.staff.show', $staffUser) }}" class="form-inline">
                    <label class="mr-2">Année :</label>
                    <select name="annee" class="form-control" onchange="this.form.submit()">
                        @foreach ($annees as $a)
                            <option value="{{ $a }}" {{ $a == $anneeSelectionnee ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        @foreach ($mois as $m)
            @include('comptabilite.echeancier._mois', ['m' => $m, 'canEdit' => $canEdit, 'storeRouteName' => 'echeancier.staff.store', 'bulletinRouteName' => 'echeancier.staff.bulletin', 'payee' => $staffUser])
        @endforeach

    </div>
@endsection
