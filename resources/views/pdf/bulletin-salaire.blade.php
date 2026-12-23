<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @php
        $aDetail = !empty($detailHeures) && $detailHeures->isNotEmpty();
    @endphp
    <x-pdf.styles />
    <style>
        @page { margin: 1.3cm 1.8cm; }
        body { font-size: 11.5px; }
        table.kv td { padding: 2px 8px 2px 0; }
        table.doc-infos { margin: 8px 0; }
        table.doc-table { margin: 6px 0 10px; }
        table.heures { font-size: 10px; }
        table.heures th, table.heures td { padding: 3px 5px; }
        table.heures tr.bloc td { background: {{ \App\Support\PdfTheme::fond() }}; font-weight: bold; color: {{ \App\Support\PdfTheme::secondaire() }}; }
        .section { font-size: 11px; font-weight: bold; margin-top: 10px; color: {{ \App\Support\PdfTheme::primaire() }}; text-transform: uppercase; }
        .statut-box { text-align: center; padding: 7px; margin: 10px 0; font-weight: bold; border-radius: 3px; }
        .statut-paye { border: 1px solid #1d7a3c; color: #1d7a3c; }
        .statut-acompte { border: 1px solid #9a7a00; color: #9a7a00; }
        .statut-non-paye { border: 2px solid #c00; color: #c00; }
        table.pied { width: 100%; margin-top: 20px; }
        table.pied td { vertical-align: top; width: 50%; }
        .zone-signature { height: 3cm; }
        .zone-signature img.cachet { left: 0.6cm; height: 2.9cm; }
        .zone-signature img.signature { left: 1.7cm; top: 0.3cm; height: 2.2cm; max-width: 5.5cm; }
    </style>
</head>
<body>
    <x-pdf.entete :school="$school" :logo="$logo">
        <x-slot:droite>
            <x-pdf.cartouche label="Période" :valeur="ucfirst($mois->translatedFormat('F Y'))" :detail="'Émis le ' . now()->format('d/m/Y')" />
        </x-slot:droite>
    </x-pdf.entete>

    <x-pdf.titre>Bulletin de salaire</x-pdf.titre>

    <table class="doc-infos">
        <tr><td>
        <table class="kv">
            <tr><td><strong>Nom:</strong></td><td>{{ $label }}</td></tr>
            <tr><td><strong>Fonction:</strong></td><td>{{ $typeLabel }}</td></tr>
            @if (!empty($detailFiscal))
                <tr><td><strong>Personnes à charge:</strong></td><td>{{ $personnesACharge ?? 0 }}</td></tr>
                <tr><td><strong>Situation:</strong></td><td>{{ ($marie ?? false) ? 'Marié(e)' : 'Non marié(e)' }}</td></tr>
            @endif
        </table>
        </td></tr>
    </table>

    @if ($aDetail)
        <div class="section">Détail des heures</div>
        <table class="kv" style="margin-bottom:2px; font-size:9px;">
            <tr><td><strong>Taux horaire:</strong></td><td>{{ number_format($tauxHoraire, 0, ' ', ' ') }} FCFA</td></tr>
        </table>
        <table class="doc-table grille heures">
            <tr>
                <th>Classe / Matière</th>
                <th style="width:50px;">Heures</th>
                <th style="width:75px;">Montant (FCFA)</th>
            </tr>
            @foreach ($detailHeures as $bloc)
                <tr class="bloc">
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
            <tr class="total">
                <td>TOTAL</td>
                <td class="right">{{ number_format($detailHeures->sum('total_heures'), 1) }}h</td>
                <td class="right">{{ number_format($detailHeures->sum('total_montant'), 0, ' ', ' ') }}</td>
            </tr>
        </table>
    @endif

    @if (!empty($detailFiscal))
        <div class="section">Éléments de paie</div>
        <table class="doc-table details">
            <tr><th>Désignation</th><th style="text-align:right;">Montant (FCFA)</th></tr>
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
            <tr class="total">
                <td>SALAIRE NET</td>
                <td class="right">{{ number_format($detailFiscal['net'], 0, ' ', ' ') }}</td>
            </tr>
        </table>
    @endif

    <table class="doc-table details">
        <tr><th>Désignation</th><th style="text-align:right;">Montant (FCFA)</th></tr>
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
        <tr class="total">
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

    <table class="pied">
        <tr>
            <td></td>
            <td>
                <x-pdf.signature
                    :ville="$school['city']"
                    :date="now()->format('d/m/Y')"
                    :titre="$imprimePar->roleLabelAccorde()"
                    :nom="$imprimePar->nomComplet()"
                    :cachet="$cachet"
                    :signature="$signature" />
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        Ce bulletin récapitule les paiements de salaire enregistrés pour la période indiquée.<br>
        Imprimé par {{ $imprimePar->nomAvecRole() }} le {{ now()->format('d/m/Y à H:i') }}
    </div>
</body>
</html>
