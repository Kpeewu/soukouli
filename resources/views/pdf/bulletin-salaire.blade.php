<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0.8cm 1.2cm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: 11px; }
        .center { text-align: center; }
        .right { text-align: right; }
        table.kv td { padding: 1px 6px 1px 0; }
        .box { border: 1px solid #000; padding: 6px; margin: 8px 0; }
        table.details { width: 100%; border-collapse: collapse; margin: 8px 0; }
        table.details th, table.details td { border: 1px solid #000; padding: 5px; }
        table.details th { background: #dcdcdc; }
        .total-row td { background: #f0f0f0; font-weight: bold; }
        .statut-box { text-align: center; padding: 6px; margin: 8px 0; font-weight: bold; }
        .statut-paye { border: 1px solid #1d7a3c; color: #1d7a3c; }
        .statut-acompte { border: 1px solid #9a7a00; color: #9a7a00; }
        .statut-non-paye { border: 2px solid #c00; color: #c00; }
        .signature { text-align: right; margin-top: 16px; }
        .signature .sign-box { display: inline-block; width: 6cm; text-align: center; }
        .signature .line { border-top: 1px solid #000; margin-top: 18px; padding-top: 2px; }
        .footer { text-align: center; font-size: 9px; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="center">
        <div style="font-size:10px; text-transform:uppercase;">
            Ministère des Enseignements Primaire et Secondaire<br>
            Technique et de l'Artisanat
        </div>
        <div style="font-size:13px; font-weight:bold; margin-top:4px;">{{ $school['type'] }} {{ $school['name'] }}</div>
        <div style="font-size:10px;">
            {{ $school['motto'] }}<br>
            {{ $school['bp'] }} <em>{{ $school['city'] }} - {{ $school['country'] }}</em>
        </div>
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
        </table>
    </div>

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
