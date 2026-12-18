@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">
                    Configuration des grilles horaires
                </h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Emploi du temps</li>
                        <li class="breadcrumb-item">Configuration</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Grille horaire par niveau</h3>
            </div>
            <div class="block-content">
                <p class="font-size-sm text-muted">
                    Définissez, pour chaque niveau, la plage d'enseignement de la journée, la durée d'une heure de
                    cours et les pauses. Cette grille sert ensuite à construire l'emploi du temps des classes de ce
                    niveau.
                </p>

                @if ($sidebarCycles->count() > 1)
                    <ul class="nav nav-tabs nav-tabs-alt" role="tablist">
                        @foreach ($sidebarCycles as $cycle)
                            @php $promotionsDuCycle = $sidebarPromotions->where('cycle_id', $cycle->id); @endphp
                            @continue($promotionsDuCycle->count() === 0)
                            <li class="nav-item">
                                <a class="nav-link {{ $loop->first ? 'active' : '' }}" href="#cycle-{{ $cycle->id }}"
                                    data-toggle="tab">
                                    {{ $cycle->nom }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="tab-content">
                    @forelse ($sidebarCycles as $cycle)
                        @php
                            $promotionsDuCycle = $sidebarPromotions->where('cycle_id', $cycle->id)->unique('nom')->sortBy('ordre');
                        @endphp
                        @continue($promotionsDuCycle->count() === 0)
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="cycle-{{ $cycle->id }}"
                            role="tabpanel">
                            <div class="table-responsive pt-3">
                                <table class="table table-bordered table-striped table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Niveau</th>
                                            <th class="text-center" style="width: 180px;">Statut</th>
                                            <th class="text-center" style="width: 150px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($promotionsDuCycle as $promotion)
                                            @php $configuree = $grillesConfigurees->has($promotion->cycle_id . '-' . $promotion->nom); @endphp
                                            <tr>
                                                <td>{{ $promotion->nom }}</td>
                                                <td class="text-center">
                                                    @if ($configuree)
                                                        <span class="badge badge-success">Configurée</span>
                                                    @else
                                                        <span class="badge badge-warning">Non configurée</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <a href="{{ route('grille_horaire.edit', $promotion) }}"
                                                        class="btn btn-sm btn-primary">
                                                        <i class="fa fa-cog"></i> Configurer
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="alert alert-info">Aucun niveau accessible pour le moment.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
