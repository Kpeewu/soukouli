<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">
            <a data-toggle="collapse" href="#historique-salaire" class="text-body">
                <i class="fa fa-history mr-1"></i>Historique du salaire
                <span class="text-muted font-size-sm font-w400">({{ $historique->count() }})</span>
            </a>
        </h3>
    </div>
    <div class="collapse" id="historique-salaire">
        <div class="block-content">
            @forelse ($historique as $h)
                <div class="d-flex justify-content-between align-items-start py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div>
                        @if (($montrerType ?? false) && $h->ancien_type !== $h->nouveau_type)
                            <div>
                                Type :
                                <strong>{{ $h->ancien_type ? ucfirst($h->ancien_type) : '—' }}</strong>
                                →
                                <strong>{{ $h->nouveau_type ? ucfirst($h->nouveau_type) : '—' }}</strong>
                            </div>
                        @endif
                        <div>
                            Montant :
                            <strong>{{ number_format($h->ancien_montant ?? 0, 0, ',', ' ') }} FCFA</strong>
                            →
                            <strong>{{ number_format($h->nouveau_montant ?? 0, 0, ',', ' ') }} FCFA</strong>
                        </div>
                    </div>
                    <div class="text-muted font-size-sm text-right flex-shrink-0 ml-2">
                        {{ $h->created_at->format('d/m/Y à H:i') }}<br>
                        {{ $h->modifiePar ? trim(($h->modifiePar->prenom ?? '') . ' ' . ($h->modifiePar->nom ?? '')) : 'Inconnu' }}
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">Aucune modification enregistrée.</p>
            @endforelse
        </div>
    </div>
</div>
