<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 1.5cm 2cm 2.8cm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: 13px; line-height: 1.6; }
        table.header { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.header td { vertical-align: top; width: 50%; }
        table.header td.right { text-align: right; }
        .logo-wrap { text-align: center; margin: 10px 0 15px; }
        .logo-wrap img { height: 70px; }
        h1 { text-align: center; font-size: 20px; text-decoration: underline; margin: 15px 0 6px; letter-spacing: 1px; }
        .reference { text-align: center; font-size: 11px; margin-bottom: 30px; }
        .corps p { text-align: justify; margin: 0 0 14px; }
        .infos { margin: 10px 0 20px 30px; border-collapse: collapse; }
        .infos td { padding: 3px 10px 3px 0; vertical-align: top; }
        .infos td.label { width: 6cm; }
        table.signature { width: 100%; margin-top: 30px; border-collapse: collapse; }
        table.signature td { width: 50%; vertical-align: top; }
        table.signature td.bloc { text-align: center; }
        .zone-signature { position: relative; height: 3.2cm; margin: 4px 0; }
        .zone-signature img.cachet { position: absolute; left: 0.6cm; top: 0; height: 3.1cm; opacity: 0.85; }
        .zone-signature img.signature { position: absolute; left: 1.8cm; top: 0.3cm; height: 2.4cm; max-width: 6cm; }
        .footer { position: fixed; bottom: -2.2cm; left: 0; right: 0; height: 2cm; border-top: 1px solid #999; padding-top: 6px; font-size: 9px; color: #444; }
        .footer table { width: 100%; border-collapse: collapse; }
        .footer td { vertical-align: middle; }
        .footer td.qr { width: 2cm; }
        .footer td.qr img { width: 1.8cm; height: 1.8cm; }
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
        <table>
            <tr>
                <td class="qr"><img src="{{ $qrCode }}"></td>
                <td>
                    Attestation n° <strong>{{ $attestation->numero }}</strong> générée le {{ $attestation->generated_at->format('d/m/Y à H:i') }}.<br>
                    Pour vérifier son authenticité, scannez ce QR code ou rendez-vous sur :<br>
                    {{ $urlVerification }}
                </td>
            </tr>
        </table>
    </div>

    <table class="header">
        <tr>
        <td>
            <strong>{{ $school['type'] }}<br>{{ mb_strtoupper($school['name']) }}</strong><br>
            {{ $school['motto'] }}<br>
            {{ $school['bp'] }} {{ $school['city'] }} - {{ $school['country'] }}
            @if (!empty($school['phone']))<br>Tél : {{ $school['phone'] }}@endif
            @if (!empty($school['email']))<br>{{ $school['email'] }}@endif
        </td>
        <td class="right"></td>
        </tr>
    </table>

    @if ($logo)
        <div class="logo-wrap">
            <img src="{{ $logo }}">
        </div>
    @endif

    <h1>ATTESTATION D'EMPLOI</h1>
    <div class="reference">N° {{ $attestation->numero }}</div>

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
        <td class="bloc">
            Fait à {{ ucfirst(strtolower($school['city'])) }}, le {{ $attestation->generated_at->format('d/m/Y') }}<br>
            <strong>{{ $a['signataire_titre'] }}</strong>
            <div class="zone-signature">
                @if ($cachet)
                    <img class="cachet" src="{{ $cachet }}">
                @endif
                @if ($signature)
                    <img class="signature" src="{{ $signature }}">
                @endif
            </div>
            <strong>{{ $a['signataire_nom'] }}</strong>
        </td>
        </tr>
    </table>
</body>
</html>
