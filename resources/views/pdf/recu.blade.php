<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 0.7cm 1cm; }
        body { font-size: 10px; }
        table.eleve td { width: 25%; }
        table.eleve td.label { width: 15%; }
        table.details { margin: 9px 0 4px; }
        table.details td.montant { text-align: right; }
        table.details tr.total td { font-size: 11px; }
        .lettres { font-size: 9px; margin: 4px 0 6px; }
        table.infos td { padding: 1px 8px 1px 0; }
        table.pied { width: 100%; margin-top: 10px; table-layout: fixed; }
        table.pied td.col { vertical-align: top; }
    </style>
</head>
<body>
    @php
        $classe = $eleve->getClasseActuelle();
        $montant = number_format($paiement->montant, 0, ' ', ' ');
        $designation = $paiement->configurationFrais->typeFrais->nom ?? $paiement->motif;
    @endphp

    <x-pdf.entete :school="$school" :logo="$logo">
        <x-slot:droite>
            <x-pdf.cartouche label="Reçu N°" :valeur="$recu->numero" :detail="$recu->date_emission->format('d/m/Y à H:i')" />
        </x-slot:droite>
    </x-pdf.entete>

    <x-pdf.titre>Reçu de paiement</x-pdf.titre>

    <table class="doc-infos eleve" style="margin-top: 6px;">
        <tr>
            <td class="label">Élève</td>
            <td><strong>{{ mb_strtoupper($eleve->nom) }} {{ $eleve->prenom }}</strong></td>
            <td class="label">Matricule</td>
            <td>{{ $eleve->matricule ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Classe</td>
            <td>{{ $classe ? $classe->nom : '-' }}</td>
            <td class="label">Cycle</td>
            <td>{{ $classe?->promotion?->cycle?->nom ?? '-' }}</td>
        </tr>
    </table>

    <table class="doc-table details">
        <tr><th>Désignation</th><th style="text-align:right;">Montant (FCFA)</th></tr>
        <tr>
            <td>{{ $designation }}@if ($paiement->tranche) — {{ $paiement->tranche->nom }}@endif</td>
            <td class="montant">{{ $montant }}</td>
        </tr>
        <tr class="total">
            <td>TOTAL PAYÉ</td>
            <td class="montant">{{ $montant }} FCFA</td>
        </tr>
    </table>

    @if ($montantEnLettres)
        <div class="lettres">
            Arrêté le présent reçu à la somme de : <strong><em>{{ ucfirst($montantEnLettres) }} francs CFA</em></strong>
        </div>
    @endif

    <table class="infos">
        <tr><td class="muted">Mode de paiement :</td><td>{{ ucfirst(str_replace('_', ' ', $paiement->mode_paiement ?? $paiement->methode)) }}</td></tr>
        @if ($paiement->reference)
            <tr><td class="muted">Référence :</td><td>{{ $paiement->reference }}</td></tr>
        @endif
        @if ($paiement->notes)
            <tr><td class="muted">Notes :</td><td>{{ $paiement->notes }}</td></tr>
        @endif
    </table>

    <table class="pied">
        <tr>
            <td class="col" style="width: 55%;">
                <x-pdf.verification :qr-code="$qrCode" :url="$urlVerification" />
            </td>
            <td class="col">
                <x-pdf.signature
                    :ville="$school['city']"
                    :date="$recu->date_emission->format('d/m/Y')"
                    :titre="$comptable?->roleLabelAccorde()"
                    :nom="$comptable?->nomComplet()"
                    :cachet="$cachet"
                    :signature="$signature" />
            </td>
        </tr>
    </table>

    @if ($recu->annule)
        <div class="doc-annule">
            <div style="font-size:13px; font-weight:bold;">REÇU ANNULÉ</div>
            <div style="font-size:8.5px;">Motif : {{ $recu->motif_annulation }}</div>
        </div>
    @endif

    <div class="doc-footer">
        Ce reçu est un document officiel de paiement. Conservez-le précieusement pour toute réclamation.
        @if ($imprime_par)
            <br>Imprimé par {{ $imprime_par->nomAvecRole() }} le {{ now()->format('d/m/Y à H:i') }}
        @endif
    </div>
</body>
</html>
