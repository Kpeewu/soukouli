@props(['jours', 'selectedJours' => [], 'heureDebut' => '', 'heureFin' => '', 'canManage' => true])

<div class="plage-row border rounded-sm p-3 mb-2 bg-body-light">
    <div class="d-flex flex-wrap align-items-start justify-content-between">
        <div class="form-group mb-2 mr-md-4 mb-md-0">
            <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Jours</label>
            <div class="btn-group btn-group-toggle flex-wrap" data-toggle="buttons">
                @foreach ($jours as $jour)
                    <label class="btn btn-sm btn-alt-secondary btn-jour @if (in_array($jour, $selectedJours)) active @endif"
                        @disabled(!$canManage)>
                        <input type="checkbox" class="jour-checkbox" value="{{ $jour }}" autocomplete="off"
                            @checked(in_array($jour, $selectedJours)) @disabled(!$canManage)>
                        {{ ucfirst(substr($jour, 0, 3)) }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="form-group mb-2 mb-md-0 mr-3">
            <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Début</label>
            <input type="text" class="js-heure-picker form-control form-control-alt input-heure-debut text-center"
                value="{{ $heureDebut }}" placeholder="--:--" @disabled(!$canManage)>
        </div>

        <div class="form-group mb-2 mr-md-4 mb-md-0">
            <label class="d-block font-w600 font-size-sm text-uppercase text-muted mb-2">Fin</label>
            <input type="text" class="js-heure-picker form-control form-control-alt input-heure-fin text-center"
                value="{{ $heureFin }}" placeholder="--:--" @disabled(!$canManage)>
        </div>

        @if ($canManage)
            <div class="form-group mb-0">
                <label class="d-block font-size-sm text-uppercase mb-2 invisible">Suppr.</label>
                <button type="button" class="btn btn-sm btn-alt-danger btn-remove-plage" title="Supprimer cette plage">
                    <i class="fa fa-trash" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    </div>
</div>
