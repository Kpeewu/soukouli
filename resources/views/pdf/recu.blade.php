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
        .signature { text-align: right; margin-top: 16px; }
        .signature .sign-box { display: inline-block; width: 6cm; text-align: center; }
        .signature .line { border-top: 1px solid #000; margin-top: 18px; padding-top: 2px; }
        .footer { text-align: center; font-size: 9px; margin-top: 8px; }
        .annule-box { border: 2px solid #f00; color: #f00; text-align: center; padding: 6px; margin-top: 8px; }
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
        <div style="font-size:13px; font-weight:bold;">REÇU DE PAIEMENT</div>
        <div style="font-size:11px; font-weight:bold;">N° {{ $recu->numero }}</div>
        <hr style="width:9cm; margin:4px auto;">
    </div>

    <table class="kv">
        <tr><td><strong>Date d'émission:</strong></td><td>{{ $recu->date_emission->format('d/m/Y à H:i') }}</td></tr>
    </table>

    @php $classe = $eleve->getClasseActuelle(); @endphp
    <div class="box">
        <table class="kv">
            <tr><td><strong>Élève:</strong></td><td>{{ $eleve->nom }} {{ $eleve->prenom }}</td></tr>
            <tr><td><strong>Matricule:</strong></td><td>{{ $eleve->matricule }}</td></tr>
            <tr><td><strong>Classe:</strong></td><td>{{ $classe ? $classe->nom : '-' }}</td></tr>
            @if($classe && $classe->promotion && $classe->promotion->cycle)
            <tr><td><strong>Cycle:</strong></td><td>{{ $classe->promotion->cycle->nom }}</td></tr>
            @endif
        </table>
    </div>

    <table class="details">
        <tr><th>Désignation</th><th>Montant (FCFA)</th></tr>
        <tr>
            <td>{{ $paiement->configurationFrais->typeFrais->nom ?? $paiement->motif }}@if($paiement->tranche) - {{ $paiement->tranche->nom }}@endif</td>
            <td class="right">{{ number_format($paiement->montant, 0, ' ', ' ') }}</td>
        </tr>
        <tr class="total-row">
            <td>TOTAL</td>
            <td class="right">{{ number_format($paiement->montant, 0, ' ', ' ') }}</td>
        </tr>
    </table>

    <table class="kv">
        <tr><td><strong>Mode de paiement:</strong></td><td>{{ ucfirst(str_replace('_', ' ', $paiement->mode_paiement ?? $paiement->methode)) }}</td></tr>
        @if($paiement->reference)
        <tr><td><strong>Référence:</strong></td><td>{{ $paiement->reference }}</td></tr>
        @endif
        @if($paiement->notes)
        <tr><td><strong>Notes:</strong></td><td>{{ $paiement->notes }}</td></tr>
        @endif
    </table>

    <div class="signature">
        <div class="sign-box">
            <strong>{{ $comptable->accordTitre('Le Comptable', 'La Comptable') }}</strong>
            <div class="line">{{ trim(($comptable->prenom ?? '') . ' ' . ($comptable->nom ?? '')) ?: $comptable->username }}</div>
        </div>
    </div>

    <div class="footer">
        <em>Ce reçu est un document officiel de paiement.</em><br>
        <em>Conservez-le précieusement pour toute réclamation.</em>
        @if($imprime_par)
            <br>
            <em>Imprimé par {{ trim(($imprime_par->prenom ?? '') . ' ' . ($imprime_par->nom ?? '')) }} ({{ $imprime_par->roleLabelAccorde() }})</em>
        @endif
    </div>

    @if($recu->annule)
    <div class="annule-box">
        <div style="font-size:14px; font-weight:bold;">ANNULÉ</div>
        <div style="font-size:9px;">Motif: {{ $recu->motif_annulation }}</div>
    </div>
    @endif
</body>
</html>
