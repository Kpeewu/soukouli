@extends('layouts.dashboard')

@section('main-content')

    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Voir les interrogations
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Évaluations</li>
                        <li class="breadcrumb-item">Voir les interrogations</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        @include('components.cycle-classe-navigator', [
            'cycles' => $sidebarCycles,
            'promotions' => $sidebarPromotions,
            'leafRoute' => 'view_interrogation_cours',
            'leafLabel' => 'Voir les interrogations',
            'navId' => 'interrogationVoirNav',
        ])
    </div>

@endsection
