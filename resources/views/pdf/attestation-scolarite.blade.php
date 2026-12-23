<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 1.5cm 2cm; }
        body { font-size: 13px; line-height: 1.6; }
        .doc-titre { font-size: 20px; margin: 26px 0 35px; }
        .corps p { text-align: justify; margin: 0 0 14px; }
        .infos { margin: 10px 0 20px 30px; }
        .infos td { padding: 3px 10px 3px 0; vertical-align: top; }
        .infos td.label { width: 6cm; color: {{ \App\Support\PdfTheme::secondaire() }}; }
        table.signature { width: 100%; margin-top: 40px; }
        table.signature td { width: 50%; vertical-align: top; }
        .zone-signature { height: 3.2cm; }
        .zone-signature img.cachet { left: 0.6cm; height: 3.1cm; }
        .zone-signature img.signature { left: 1.8cm; top: 0.3cm; height: 2.4cm; max-width: 6cm; }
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

    <x-pdf.entete :school="$school" :logo="$logo">
        <x-slot:droite>
            <x-pdf.cartouche label="Année scolaire" :valeur="$annee->annee ?? ''" />
        </x-slot:droite>
    </x-pdf.entete>

    <x-pdf.titre>Attestation de scolarité</x-pdf.titre>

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
            <td>
                <x-pdf.signature
                    :ville="$school['city']"
                    :date="now()->format('d/m/Y')"
                    :titre="$titreDirecteur"
                    :nom="$nomDirecteur"
                    :cachet="$cachet ?? null"
                    :signature="$signature ?? null" />
            </td>
        </tr>
    </table>
</body>
</html>
