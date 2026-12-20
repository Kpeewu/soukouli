<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 1.5cm 2cm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: 13px; line-height: 1.6; }
        table.header { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.header td { vertical-align: top; width: 50%; }
        table.header td.right { text-align: right; }
        .logo-wrap { text-align: center; margin: 10px 0 20px; }
        .logo-wrap img { height: 70px; }
        h1 { text-align: center; font-size: 20px; text-decoration: underline; margin: 20px 0 35px; letter-spacing: 1px; }
        .corps p { text-align: justify; margin: 0 0 14px; }
        .infos { margin: 10px 0 20px 30px; border-collapse: collapse; }
        .infos td { padding: 3px 10px 3px 0; vertical-align: top; }
        .infos td.label { width: 6cm; }
        table.signature { width: 100%; margin-top: 40px; border-collapse: collapse; }
        table.signature td { width: 50%; vertical-align: top; }
        table.signature td.bloc { text-align: center; }
        .signature .espace { height: 2.5cm; }
    </style>
</head>
<body>
    @php
        $feminin = strtoupper((string) $eleve->sexe) === 'F';
        $timestamp = $eleve->date_naissance ? strtotime($eleve->date_naissance) : false;
        $dateNaissance = $timestamp ? date('d/m/Y', $timestamp) : '-';
        $nomDirecteur = $directeur ? trim(($directeur->prenom ?? '') . ' ' . ($directeur->nom ?? '')) : '';
        $titreDirecteur = $directeur ? $directeur->accordTitre('Le Directeur', 'La Directrice') : 'Le Directeur';
        $cycle = $classe->promotion->cycle ?? null;
        $etablissement = $school['full_name'] ?: $school['name'];
    @endphp

    <table class="header">
        <tr>
        <td>
            <strong>{{ $school['type'] }}<br>{{ strtoupper($school['name']) }}</strong><br>
            {{ $school['motto'] }}<br>
            {{ $school['bp'] }} {{ $school['city'] }} - {{ $school['country'] }}
            @if (!empty($school['phone']))<br>Tél : {{ $school['phone'] }}@endif
        </td>
        <td class="right">
            <strong>Année scolaire : {{ $annee->annee ?? '' }}</strong>
        </td>
        </tr>
    </table>

    <div class="logo-wrap">
        <img src="{{ $logo }}">
    </div>

    <h1>ATTESTATION DE SCOLARITÉ</h1>

    <div class="corps">
        <p>
            {{ $titreDirecteur }}{{ $cycle ? ' du cycle ' . $cycle->nom : '' }}{{ $etablissement ? ' de l’établissement ' . $etablissement : '' }}, soussigné{{ $directeur && $directeur->civilite === 'Mme' ? 'e' : '' }},
            atteste que l'élève :
        </p>

        <table class="infos">
            <tr>
                <td class="label">Nom et prénom(s)</td>
                <td>: <strong>{{ strtoupper($eleve->nom) }} {{ $eleve->prenom }}</strong></td>
            </tr>
            <tr>
                <td class="label">{{ $feminin ? 'Née' : 'Né' }} le</td>
                <td>: {{ $dateNaissance }}@if (!empty($eleve->lieu_naissance)) à {{ $eleve->lieu_naissance }}@endif</td>
            </tr>
            <tr>
                <td class="label">Matricule</td>
                <td>: {{ $eleve->matricule ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Classe</td>
                <td>: {{ $classe->nom }}</td>
            </tr>
        </table>

        <p>
            est régulièrement {{ $feminin ? 'inscrite' : 'inscrit' }} dans notre établissement et
            y suit les cours en classe de <strong>{{ $classe->nom }}</strong>
            au titre de l'année scolaire <strong>{{ $annee->annee ?? '' }}</strong>.
        </p>

        <p>
            En foi de quoi, la présente attestation lui est délivrée pour servir et valoir ce que de droit.
        </p>
    </div>

    <table class="signature">
        <tr>
        <td></td>
        <td class="bloc">
            Fait à {{ ucfirst(strtolower($school['city'])) }}, le {{ now()->format('d/m/Y') }}<br>
            <strong>{{ $titreDirecteur }}</strong>
            <div class="espace"></div>
            <strong>{{ $nomDirecteur }}</strong>
        </td>
        </tr>
    </table>
</body>
</html>
