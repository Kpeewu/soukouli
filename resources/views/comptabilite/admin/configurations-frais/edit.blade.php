@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <h1 class="flex-sm-fill h3 my-2">Modifier la configuration</h1>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Comptabilite</li>
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('configurations-frais.index') }}">Configurations</a></li>
                        <li class="breadcrumb-item">Modifier</li>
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
            <div class="block-header">
                <h3 class="block-title">Modifier: {{ $config->typeFrais->nom }} - {{ $config->cycle->nom }}</h3>
            </div>
            <div class="block-content">
                <form action="{{ route('configurations-frais.update', $config) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="type_frais_id">Type de frais <span class="text-danger">*</span></label>
                                <select class="form-control @error('type_frais_id') is-invalid @enderror"
                                        id="type_frais_id" name="type_frais_id" required>
                                    @foreach($typesFrais as $type)
                                        <option value="{{ $type->id }}" {{ old('type_frais_id', $config->type_frais_id) == $type->id ? 'selected' : '' }}>
                                            {{ $type->nom }} ({{ $type->code }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('type_frais_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="montant">Montant (FCFA) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('montant') is-invalid @enderror"
                                       id="montant" name="montant" value="{{ old('montant', $config->montant) }}" required min="0">
                                @error('montant')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="cycle_id">Cycle <span class="text-danger">*</span></label>
                                <select class="form-control @error('cycle_id') is-invalid @enderror"
                                        id="cycle_id" name="cycle_id" required>
                                    @foreach($cycles as $cycle)
                                        <option value="{{ $cycle->id }}" {{ old('cycle_id', $config->cycle_id) == $cycle->id ? 'selected' : '' }}>
                                            {{ $cycle->nom }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('cycle_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="niveau">Niveau</label>
                                <select class="form-control @error('niveau') is-invalid @enderror"
                                        id="niveau" name="niveau">
                                    <option value="">Tous les niveaux du cycle</option>
                                </select>
                                @error('niveau')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="actif" name="actif" value="1"
                                   {{ old('actif', $config->actif) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="actif">Configuration active</label>
                        </div>
                    </div>

                    <hr>
                    @include('comptabilite.admin.configurations-frais._tranches', [
                        'titre' => 'Tranches de paiement',
                        'tranches' => old('tranches', $config->tranches->map(fn ($tranche) => [
                            'id' => $tranche->id,
                            'nom' => $tranche->nom,
                            'montant' => $tranche->montant,
                            'date_limite' => $tranche->date_limite->format('Y-m-d'),
                        ])->all()),
                    ])

                    <hr>

                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-check mr-2"></i>Mettre a jour
                        </button>
                        <x-back-button :fallback="route('configurations-frais.index')" label="Annuler" class="btn btn-secondary" />
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const niveauxParCycle = {
            @foreach($cycles as $cycle)
                {{ $cycle->id }}: [
                    @php
                        $niveauxUniques = $cycle->promotions->pluck('nom')->unique()->sort()->values();
                    @endphp
                    @foreach($niveauxUniques as $niv)
                        '{{ $niv }}'{{ !$loop->last ? ',' : '' }}
                    @endforeach
                ],
            @endforeach
        };

        const currentNiveau = '{{ old('niveau', $config->niveau) }}';

        function updateNiveaux() {
            const cycleId = document.getElementById('cycle_id').value;
            const niveauSelect = document.getElementById('niveau');
            niveauSelect.innerHTML = '<option value="">Tous les niveaux du cycle</option>';

            if (cycleId && niveauxParCycle[cycleId]) {
                niveauxParCycle[cycleId].forEach(function(niveau) {
                    const option = document.createElement('option');
                    option.value = niveau;
                    option.textContent = niveau;
                    if (currentNiveau === niveau) {
                        option.selected = true;
                    }
                    niveauSelect.appendChild(option);
                });
            }
        }

        document.getElementById('cycle_id').addEventListener('change', updateNiveaux);
        updateNiveaux();
    </script>
@endsection
