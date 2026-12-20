<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @php
        $aDetail = !empty($detailHeures) && $detailHeures->isNotEmpty();
    @endphp
    <style>
        @page { margin: {{ $aDetail ? '1cm 1.5cm' : '0.8cm 1.2cm' }}; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: {{ $aDetail ? '10px' : '11px' }}; }
        .center { text-align: center; }
        .right { text-align: right; }
        table.kv td { padding: 1px 6px 1px 0; }
        .box { border: 1px solid #000; padding: {{ $aDetail ? '4px' : '6px' }}; margin: {{ $aDetail ? '4px 0' : '8px 0' }}; }
        table.details { width: 100%; border-collapse: collapse; margin: {{ $aDetail ? '4px 0' : '8px 0' }}; }
        table.details th, table.details td { border: 1px solid #000; padding: {{ $aDetail ? '3px 4px' : '5px' }}; }
        table.details th { background: #dcdcdc; }
        .total-row td { background: #f0f0f0; font-weight: bold; }
        table.heures { width: 100%; border-collapse: collapse; margin: 4px 0; font-size: 9px; }
        table.heures th, table.heures td { border: 1px solid #000; padding: 2px 4px; }
        table.heures th { background: #dcdcdc; }
        .statut-box { text-align: center; padding: {{ $aDetail ? '4px' : '6px' }}; margin: {{ $aDetail ? '4px 0' : '8px 0' }}; font-weight: bold; }
        .statut-paye { border: 1px solid #1d7a3c; color: #1d7a3c; }
        .statut-acompte { border: 1px solid #9a7a00; color: #9a7a00; }
        .statut-non-paye { border: 2px solid #c00; color: #c00; }
        .signature { text-align: right; margin-top: {{ $aDetail ? '10px' : '16px' }}; }
        .signature .sign-box { display: inline-block; width: 6cm; text-align: center; }
        .signature .line { border-top: 1px solid #000; margin-top: {{ $aDetail ? '12px' : '18px' }}; padding-top: 2px; }
        .footer { text-align: center; font-size: {{ $aDetail ? '8px' : '9px' }}; margin-top: {{ $aDetail ? '4px' : '8px' }}; }
    </style>
</head>
<body>
    <table style="width:100%; margin-bottom:2px;">
        <tr>
            <td style="width:60px; vertical-align:middle;">
                @if (!empty($logo))
                    <img src="{{ $logo }}" style="height:50px;">
                @endif
            </td>
            <td style="text-align:center; vertical-align:middle;">
                <div style="font-size:10px; text-transform:uppercase;">
                    Ministère des Enseignements Primaire et Secondaire<br>
                    Technique et de l'Artisanat
                </div>
                <div style="font-size:13px; font-weight:bold; margin-top:4px;">{{ $school['type'] }} {{ $school['name'] }}</div>
                <div style="font-size:10px;">
                    {{ $school['motto'] }}<br>
                    {{ $school['bp'] }} <em>{{ $school['city'] }} - {{ $school['country'] }}</em>
                </div>
            </td>
            <td style="width:60px;"></td>
        </tr>
    </table>
    <div class="center">
        <hr style="width:9cm; margin:4px auto;">
        <div style="font-size:13px; font-weight:bold;">BULLETIN DE SALAIRE</div>
        <div style="font-size:11px; font-weight:bold;">{{ ucfirst($mois->translatedFormat('F Y')) }}</div>
        <hr style="width:9cm; margin:4px auto;">
    </div>

    <table class="kv">
        <tr><td><strong>Date d'émission:</strong></td><td>{{ now()->format('d/m/Y à H:i') }}</td></tr>
    </table>

    <div class="box">
        <table class="kv">
            <tr><td><strong>Nom:</strong></td><td>{{ $label }}</td></tr>
            <tr><td><strong>Fonction:</strong></td><td>{{ $typeLabel }}</td></tr>
            @if (!empty($detailFiscal))
                <tr><td><strong>Personnes à charge:</strong></td><td>{{ $personnesACharge ?? 0 }}</td></tr>
                <tr><td><strong>Situation:</strong></td><td>{{ ($marie ?? false) ? 'Marié(e)' : 'Non marié(e)' }}</td></tr>
            @endif
        </table>
    </div>

    @if ($aDetail)
        <div style="font-size:10px; font-weight:bold; margin-top:6px;">DÉTAIL DES HEURES</div>
        <table class="kv" style="margin-bottom:2px; font-size:9px;">
            <tr><td><strong>Taux horaire:</strong></td><td>{{ number_format($tauxHoraire, 0, ' ', ' ') }} FCFA</td></tr>
        </table>
        <table class="heures">
            <tr>
                <th>Classe / Matière</th>
                <th style="width:50px;">Heures</th>
                <th style="width:75px;">Montant (FCFA)</th>
            </tr>
            @foreach ($detailHeures as $bloc)
                <tr style="background:#e8e8e8;">
                    <td style="font-weight:bold;">{{ $bloc['classe']->nom ?? 'Classe' }}</td>
                    <td class="right" style="font-weight:bold;">{{ number_format($bloc['total_heures'], 1) }}h</td>
                    <td class="right" style="font-weight:bold;">{{ number_format($bloc['total_montant'], 0, ' ', ' ') }}</td>
                </tr>
                @foreach ($bloc['matieres'] as $m)
                    <tr>
                        <td style="padding-left:10px;">{{ $m['matiere']->intitule ?? '—' }}</td>
                        <td class="right">{{ number_format($m['heures'], 1) }}h</td>
                        <td class="right">{{ number_format($m['montant'], 0, ' ', ' ') }}</td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="total-row">
                <td>TOTAL</td>
                <td class="right">{{ number_format($detailHeures->sum('total_heures'), 1) }}h</td>
                <td class="right">{{ number_format($detailHeures->sum('total_montant'), 0, ' ', ' ') }}</td>
            </tr>
        </table>
    @endif

    @if (!empty($detailFiscal))
        <div style="font-size:10px; font-weight:bold; margin-top:6px;">ÉLÉMENTS DE PAIE</div>
        <table class="details">
            <tr><th>Désignation</th><th>Montant (FCFA)</th></tr>
            <tr>
                <td>Salaire brut</td>
                <td class="right">{{ number_format($detailFiscal['brut'], 0, ' ', ' ') }}</td>
            </tr>
            @foreach ($detailFiscal['cotisations'] as $cot)
                @if (!($cot['apres_impot'] ?? false) && $cot['part_salariale'] > 0)
                    <tr>
                        <td>{{ $cot['nom'] }} (retenue salariale)</td>
                        <td class="right">-{{ number_format($cot['part_salariale'], 0, ' ', ' ') }}</td>
                    </tr>
                @endif
            @endforeach
            @if ($detailFiscal['abattement'] > 0)
                <tr>
                    <td style="color:#666;">Abattement forfaitaire (pour mémoire)</td>
                    <td class="right" style="color:#666;">{{ number_format($detailFiscal['abattement'], 0, ' ', ' ') }}</td>
                </tr>
            @endif
            @if ($detailFiscal['deduction_charges_famille'] > 0)
                <tr>
                    <td style="color:#666;">Déduction charges de famille (pour mémoire)</td>
                    <td class="right" style="color:#666;">{{ number_format($detailFiscal['deduction_charges_famille'], 0, ' ', ' ') }}</td>
                </tr>
            @endif
            <tr>
                <td style="color:#666;">Base imposable (équivalent mensuel)</td>
                <td class="right" style="color:#666;">{{ number_format($detailFiscal['base_imposable'], 0, ' ', ' ') }}</td>
            </tr>
            @if ($detailFiscal['reductions_impot'] > 0)
                <tr>
                    <td style="color:#666;">Impôt avant réductions (pour mémoire)</td>
                    <td class="right" style="color:#666;">{{ number_format($detailFiscal['impot_avant_reductions'], 0, ' ', ' ') }}</td>
                </tr>
                <tr>
                    <td style="color:#666;">Réductions d'impôt (pour mémoire)</td>
                    <td class="right" style="color:#666;">{{ number_format($detailFiscal['reductions_impot'], 0, ' ', ' ') }}</td>
                </tr>
            @endif
            <tr>
                <td>{{ $detailFiscal['regime']?->nom_impot ?? 'Impôt sur salaire' }}</td>
                <td class="right">-{{ number_format($detailFiscal['impot'], 0, ' ', ' ') }}</td>
            </tr>
            @foreach ($detailFiscal['cotisations'] as $cot)
                @if (($cot['apres_impot'] ?? false) && $cot['part_salariale'] > 0)
                    <tr>
                        <td>{{ $cot['nom'] }}</td>
                        <td class="right">-{{ number_format($cot['part_salariale'], 0, ' ', ' ') }}</td>
                    </tr>
                @endif
            @endforeach
            <tr class="total-row">
                <td>SALAIRE NET</td>
                <td class="right">{{ number_format($detailFiscal['net'], 0, ' ', ' ') }}</td>
            </tr>
        </table>
    @endif

    <table class="details">
        <tr><th>Désignation</th><th>Montant (FCFA)</th></tr>
        <tr>
            <td>Salaire prévu</td>
            <td class="right">{{ number_format($resume['montant_prevu'], 0, ' ', ' ') }}</td>
        </tr>
        @forelse ($paiements as $p)
            <tr>
                <td>Paiement du {{ $p->date_paiement->format('d/m/Y') }}{{ $p->commentaire ? ' — ' . $p->commentaire : '' }}</td>
                <td class="right">{{ number_format($p->montant, 0, ' ', ' ') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="2" class="center">Aucun paiement enregistré pour cette période</td>
            </tr>
        @endforelse
        <tr class="total-row">
            <td>TOTAL PAYÉ</td>
            <td class="right">{{ number_format($resume['total_paye'], 0, ' ', ' ') }}</td>
        </tr>
        @if ($resume['reste'] > 0)
            <tr>
                <td><strong>Reste à payer</strong></td>
                <td class="right">{{ number_format($resume['reste'], 0, ' ', ' ') }}</td>
            </tr>
        @endif
    </table>

    @if ($resume['statut'] === 'paye')
        <div class="statut-box statut-paye">Salaire soldé intégralement pour cette période.</div>
    @elseif ($resume['statut'] === 'acompte')
        <div class="statut-box statut-acompte">Acompte(s) versé(s) — reste à payer: {{ number_format($resume['reste'], 0, ' ', ' ') }} FCFA.</div>
    @elseif ($resume['statut'] === 'non_paye')
        <div class="statut-box statut-non-paye">Aucun paiement enregistré pour cette période.</div>
    @else
        <div class="statut-box statut-non-paye">Aucun salaire prévu n'est configuré pour cet employé.</div>
    @endif

    <div class="signature">
        <div class="sign-box">
            <strong>{{ $imprimePar->accordTitre('Le Comptable', 'La Comptable') }}</strong>
            <div class="line">{{ trim(($imprimePar->prenom ?? '') . ' ' . ($imprimePar->nom ?? '')) ?: $imprimePar->username }}</div>
        </div>
    </div>

    <div class="footer">
        <em>Ce bulletin récapitule les paiements de salaire enregistrés pour la période indiquée.</em><br>
        <em>Imprimé par {{ trim(($imprimePar->prenom ?? '') . ' ' . ($imprimePar->nom ?? '')) }} ({{ $imprimePar->roleLabelAccorde() }})</em>
    </div>
</body>
</html>
