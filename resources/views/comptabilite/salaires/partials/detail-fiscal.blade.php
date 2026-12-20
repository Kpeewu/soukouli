{{-- Détail du calcul brut -> net. Attend $detailFiscal (TaxeSalaireService::calculer). Montants mensuels. --}}
@php
    $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $cotisationsAvantImpot = collect($detailFiscal['cotisations'])->reject(fn ($c) => $c['apres_impot'] ?? false);
    $cotisationsApresImpot = collect($detailFiscal['cotisations'])->filter(fn ($c) => $c['apres_impot'] ?? false);
@endphp
<div class="block block-rounded">
    <div class="block-content block-content-full border-bottom bg-body-light">
        <h3 class="block-title mb-0"><i class="fa fa-file-invoice mr-1 text-muted"></i>Détail fiscal</h3>
    </div>
    <div class="block-content">
        @if (!$detailFiscal['regime'])
            <p class="text-muted mb-0">Aucun régime fiscal appliqué : le net correspond au brut.</p>
        @else
            <dl class="row mb-0">
                <dt class="col-7">Salaire brut</dt>
                <dd class="col-5 text-right">{{ $fmt($detailFiscal['brut']) }}</dd>
                @foreach ($cotisationsAvantImpot as $cot)
                    @if ($cot['part_salariale'] > 0)
                        <dt class="col-7 text-muted font-size-sm">{{ $cot['nom'] }} (salarial)</dt>
                        <dd class="col-5 text-right text-muted font-size-sm">-{{ $fmt($cot['part_salariale']) }}</dd>
                    @endif
                @endforeach
                @if ($detailFiscal['abattement'] > 0)
                    <dt class="col-7 text-muted font-size-sm">Abattement forfaitaire <small>(non retenu sur le net)</small></dt>
                    <dd class="col-5 text-right text-muted font-size-sm">{{ $fmt($detailFiscal['abattement']) }}</dd>
                @endif
                @if ($detailFiscal['deduction_charges_famille'] > 0)
                    <dt class="col-7 text-muted font-size-sm">Déduction charges de famille <small>(non retenue sur le net)</small></dt>
                    <dd class="col-5 text-right text-muted font-size-sm">{{ $fmt($detailFiscal['deduction_charges_famille']) }}</dd>
                @endif
                <dt class="col-7 text-muted font-size-sm">Base imposable (équivalent mensuel)</dt>
                <dd class="col-5 text-right text-muted font-size-sm">{{ $fmt($detailFiscal['base_imposable']) }}</dd>
                @if ($detailFiscal['reductions_impot'] > 0)
                    <dt class="col-7 text-muted font-size-sm">Impôt avant réductions</dt>
                    <dd class="col-5 text-right text-muted font-size-sm">{{ $fmt($detailFiscal['impot_avant_reductions']) }}</dd>
                    <dt class="col-7 text-muted font-size-sm">Réductions d'impôt</dt>
                    <dd class="col-5 text-right text-muted font-size-sm">-{{ $fmt($detailFiscal['reductions_impot']) }}</dd>
                @endif
                <dt class="col-7">{{ $detailFiscal['regime']->nom_impot }}</dt>
                <dd class="col-5 text-right">-{{ $fmt($detailFiscal['impot']) }}</dd>
                @foreach ($cotisationsApresImpot as $cot)
                    @if ($cot['part_salariale'] > 0)
                        <dt class="col-7 text-muted font-size-sm">{{ $cot['nom'] }}</dt>
                        <dd class="col-5 text-right text-muted font-size-sm">-{{ $fmt($cot['part_salariale']) }}</dd>
                    @endif
                @endforeach
                <dt class="col-7 font-w700 border-top pt-2 mt-2">Net à payer (montant prévu)</dt>
                <dd class="col-5 text-right font-w700 border-top pt-2 mt-2">{{ $fmt($detailFiscal['net']) }}</dd>
                <dt class="col-7 text-muted font-size-sm">Charges patronales</dt>
                <dd class="col-5 text-right text-muted font-size-sm">{{ $fmt($detailFiscal['total_cotisations_patronales']) }}</dd>
                <dt class="col-7 text-muted font-size-sm">Coût total employeur</dt>
                <dd class="col-5 text-right text-muted font-size-sm">{{ $fmt($detailFiscal['cout_total_employeur']) }}</dd>
            </dl>
        @endif
    </div>
</div>
