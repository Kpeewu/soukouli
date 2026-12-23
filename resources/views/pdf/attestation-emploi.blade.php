<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 1.5cm 2cm 2.8cm; }
        body { font-size: 13px; line-height: 1.6; }
        .doc-titre { font-size: 20px; margin-top: 22px; }
        .corps p { text-align: justify; margin: 0 0 14px; }
        .infos { margin: 10px 0 20px 30px; }
        .infos td { padding: 3px 10px 3px 0; vertical-align: top; }
        .infos td.label { width: 6cm; color: {{ \App\Support\PdfTheme::secondaire() }}; }
        table.signature { width: 100%; margin-top: 30px; }
        table.signature td { width: 50%; vertical-align: top; }
        .zone-signature { height: 3.2cm; }
        .zone-signature img.cachet { left: 0.6cm; height: 3.1cm; }
        .zone-signature img.signature { left: 1.8cm; top: 0.3cm; height: 2.4cm; max-width: 6cm; }
        .footer { position: fixed; bottom: -2.2cm; left: 0; right: 0; height: 2cm; border-top: 1px solid {{ \App\Support\PdfTheme::tertiaire() }}; padding-top: 6px; font-size: 11px; }
        .footer .doc-verif img { width: 1.8cm; height: 1.8cm; }
    </style>
</head>
<body>
    @php
        $feminin = ($a['civilite'] ?? null) === 'Mme';
        $civilite = $feminin ? 'Madame' : 'Monsieur';
        $nomComplet = trim(mb_strtoupper((string) ($a['nom'] ?? '')) . ' ' . ($a['prenom'] ?? ''));
        $signataireFeminin = ($a['signataire_civilite'] ?? null) === 'Mme';
        $dateEmbauche = !empty($a['date_embauche']) ? \Illuminate\Support\Carbon::parse($a['date_embauche'])->format('d/m/Y') : null;
        $etablissement = $school['full_name'] ?: $school['name'];
    @endphp

    <div class="footer">
        <x-pdf.verification :qr-code="$qrCode" :url="$urlVerification">
            Attestation n° <strong>{{ $attestation->numero }}</strong> générée le {{ $attestation->generated_at->format('d/m/Y à H:i') }}.<br>
        </x-pdf.verification>
    </div>

    <x-pdf.entete :school="$school" :logo="$logo">
        <x-slot:droite>
            <x-pdf.cartouche label="Attestation N°" :valeur="$attestation->numero" :detail="$attestation->generated_at->format('d/m/Y')" />
        </x-slot:droite>
    </x-pdf.entete>

    <x-pdf.titre>Attestation d'emploi</x-pdf.titre>
    <div style="height: 24px;"></div>

    <div class="corps">
        <p>
            {{ $signataireFeminin ? 'Je soussignée' : 'Je soussigné' }}, <strong>{{ $a['signataire_nom'] }}</strong>,
            {{ mb_strtolower(preg_replace('/^(Le|La) /', '', $a['signataire_titre'])) }}{{ $etablissement ? ' de l’établissement ' . $etablissement : '' }},
            atteste par la présente que :
        </p>

        <table class="infos">
            <tr>
                <td class="label">Nom et prénom(s)</td>
                <td>: <strong>{{ $civilite }} {{ $nomComplet }}</strong></td>
            </tr>
            @if (!empty($a['matricule']))
                <tr>
                    <td class="label">Matricule</td>
                    <td>: {{ $a['matricule'] }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Fonction</td>
                <td>: {{ $a['fonction'] }}</td>
            </tr>
            @if ($dateEmbauche)
                <tr>
                    <td class="label">Date d'entrée en service</td>
                    <td>: {{ $dateEmbauche }}</td>
                </tr>
            @endif
        </table>

        <p>
            est {{ $feminin ? 'employée' : 'employé' }} au sein de notre établissement en qualité de
            <strong>{{ \Illuminate\Support\Str::lcfirst($a['fonction']) }}</strong>@if ($dateEmbauche) depuis le <strong>{{ $dateEmbauche }}</strong>@endif
            et y exerce ses fonctions à ce jour.
        </p>

        <p>
            En foi de quoi, la présente attestation lui est délivrée pour servir et valoir ce que de droit.
        </p>
    </div>

    <table class="signature">
        <tr>
            <td></td>
            <td>
                <x-pdf.signature
                    :ville="$school['city']"
                    :date="$attestation->generated_at->format('d/m/Y')"
                    :titre="$a['signataire_titre']"
                    :nom="$a['signataire_nom']"
                    :cachet="$cachet"
                    :signature="$signature" />
            </td>
        </tr>
    </table>
</body>
</html>
