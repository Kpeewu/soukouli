@php
    $moisCle = $m['mois']->format('Y-m');
@endphp

<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title text-capitalize">{{ $m['mois']->translatedFormat('F Y') }}</h3>
        <div class="block-options">
            <a href="{{ route($bulletinRouteName, [$payee, $moisCle]) }}" class="btn btn-sm btn-alt-secondary mr-2" target="_blank">
                <i class="fa fa-file-pdf mr-1"></i>Bulletin de salaire
            </a>
            @include('comptabilite.echeancier._statut-badge', ['statut' => $m['statut']])
        </div>
    </div>
    <div class="block-content">
        <div class="row text-center mb-3">
            <div class="col-4">
                <div class="font-size-sm text-muted">Montant prévu</div>
                <div class="font-w600">
                    {{ number_format($m['montant_prevu'], 0, ',', ' ') }} FCFA
                    @if (($m['base_calcul'] ?? null) === 'pointage')
                        <br><span class="badge badge-info font-size-xs">Calculé sur heures pointées</span>
                    @endif
                </div>
            </div>
            <div class="col-4">
                <div class="font-size-sm text-muted">Total payé</div>
                <div class="font-w600">{{ number_format($m['total_paye'], 0, ',', ' ') }} FCFA</div>
            </div>
            <div class="col-4">
                <div class="font-size-sm text-muted">Reste à payer</div>
                <div class="font-w600">{{ number_format($m['reste'], 0, ',', ' ') }} FCFA</div>
            </div>
        </div>

        @if ($m['paiements']->isNotEmpty())
            <div class="table-responsive mb-2">
                <table class="table table-sm table-bordered table-vcenter mb-0">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Date</th>
                            <th class="text-center" style="width: 150px;">Montant</th>
                            <th>Commentaire</th>
                            @if ($canEdit)
                                <th class="text-center" style="width: 60px;"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($m['paiements'] as $paiement)
                            <tr>
                                <td>{{ $paiement->date_paiement->format('d/m/Y') }}</td>
                                <td class="text-center">{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</td>
                                <td>{{ $paiement->commentaire ?? '—' }}</td>
                                @if ($canEdit)
                                    <td class="text-center">
                                        <form method="post" action="{{ route('echeancier.destroy', $paiement) }}" onsubmit="return confirm('Supprimer ce paiement ?');">
                                            @csrf
                                            @method('delete')
                                            <button type="submit" class="btn btn-sm btn-alt-danger" title="Supprimer">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted">Aucun paiement enregistré pour ce mois.</p>
        @endif

        @if ($canEdit && $m['paiementsSupprimes']->isNotEmpty())
            <div class="mb-2">
                <a data-toggle="collapse" href="#supprimes-{{ $moisCle }}-{{ $payee->id }}" class="font-size-sm text-muted">
                    <i class="fa fa-history mr-1"></i>{{ $m['paiementsSupprimes']->count() }} paiement(s) supprimé(s) — historique
                </a>
                <div class="collapse" id="supprimes-{{ $moisCle }}-{{ $payee->id }}">
                    <table class="table table-sm table-borderless mb-0 mt-1">
                        <tbody>
                            @foreach ($m['paiementsSupprimes'] as $supprime)
                                <tr class="text-muted">
                                    <td style="width: 130px;"><del>{{ $supprime->date_paiement->format('d/m/Y') }}</del></td>
                                    <td class="text-center" style="width: 150px;"><del>{{ number_format($supprime->montant, 0, ',', ' ') }} FCFA</del></td>
                                    <td class="font-size-sm">
                                        Supprimé par {{ $supprime->supprimePar?->nom ?? 'inconnu' }} {{ $supprime->supprimePar?->prenom }}
                                        le {{ $supprime->deleted_at->format('d/m/Y à H:i') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($canEdit)
            @if ($m['aucun_pointage'] ?? false)
                <div class="alert alert-info font-size-sm mb-0 mt-2">
                    <i class="fa fa-info-circle mr-1"></i>Aucune heure pointée ce mois. Veuillez saisir et valider le pointage avant d'enregistrer un paiement.
                </div>
            @elseif ($m['pointages_en_attente'] ?? false)
                <div class="alert alert-warning font-size-sm mb-0 mt-2">
                    <i class="fa fa-exclamation-triangle mr-1"></i>Des pointages sont en attente de validation pour ce mois. Veuillez les valider avant d'enregistrer un paiement.
                </div>
            @elseif ($m['reste'] > 0)
                <form method="post" action="{{ route($storeRouteName, $payee) }}" class="form-inline mt-2">
                    @csrf
                    <input type="hidden" name="mois" value="{{ $moisCle }}">
                    <label class="mr-2 sr-only" for="montant-{{ $moisCle }}-{{ $payee->id }}">Montant</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $m['reste'] }}" name="montant" id="montant-{{ $moisCle }}-{{ $payee->id }}"
                        class="form-control form-control-sm mr-2 mb-1" placeholder="Montant" style="width: 140px;" required
                        title="Maximum {{ number_format($m['reste'], 0, ',', ' ') }} FCFA (reste à payer)">
                    <label class="mr-2 sr-only" for="date-{{ $moisCle }}-{{ $payee->id }}">Date de paiement</label>
                    <input type="date" name="date_paiement" id="date-{{ $moisCle }}-{{ $payee->id }}"
                        class="form-control form-control-sm mr-2 mb-1" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required>
                    <input type="text" name="commentaire" class="form-control form-control-sm mr-2 mb-1" placeholder="Commentaire (optionnel)" style="width: 200px;">
                    <button type="submit" class="btn btn-sm btn-success mb-1">
                        <i class="fa fa-plus mr-1"></i>Ajouter un paiement
                    </button>
                </form>
            @elseif ($m['statut'] === 'indetermine')
                <p class="text-muted font-size-sm mb-0">Aucun salaire prévu n'est configuré pour cet employé : impossible d'enregistrer un paiement.</p>
            @else
                <p class="text-muted font-size-sm mb-0">Mois soldé — aucun paiement supplémentaire n'est possible.</p>
            @endif
        @endif
    </div>
</div>
