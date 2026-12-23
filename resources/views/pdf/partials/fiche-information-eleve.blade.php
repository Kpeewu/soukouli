@php
    $timestamp = strtotime($eleve->date_naissance);
    $date_naissance = $timestamp ? date('d-m-Y', $timestamp) : '-';
    $pere = $eleve->pere ?? [];
    $mere = $eleve->mere ?? [];
    $tuteur = $eleve->contact_tuteur ?? [];
    $sante = $eleve->sante ?? [];
    $photoSrc = $eleve->photoPath() ?? $photo_passeport;
@endphp

{{-- En-tête établissement --}}
<x-pdf.entete :school="$school" :logo="$logo" />
<div class="doc-titre" style="font-size:15px; margin:6px 0 14px;">Fiche d'information de l'élève</div>

{{-- Photo + informations générales --}}
<table style="width:100%; border-collapse:collapse; margin-bottom:14px;">
    <tr>
        <td style="width:28%; vertical-align:top; text-align:center;">
            <div style="border:2px solid {{ \App\Support\PdfTheme::tertiaire() }}; padding:4px; display:inline-block;">
                <img src="{{ $photoSrc }}" style="height:160px;">
            </div>
        </td>
        <td style="width:72%; vertical-align:top; padding-left:12px;">
            <div style="background:{{ \App\Support\PdfTheme::primaire() }}; color:#fff; padding:4px 8px; font-weight:bold; font-size:12px; text-transform:uppercase; border:1px solid {{ \App\Support\PdfTheme::primaire() }};">
                Informations générales
            </div>
            <table style="width:100%; border-collapse:collapse; font-size:12px; border:1px solid {{ \App\Support\PdfTheme::tertiaire() }}; border-top:none;">
                <tr>
                    <td style="padding:5px 8px; width:50%; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Nom:</strong> {{ $eleve->nom }}</td>
                    <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Prénom:</strong> {{ $eleve->prenom }}</td>
                </tr>
                <tr>
                    <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Sexe:</strong> {{ $eleve->sexe === 'M' ? 'Masculin' : 'Féminin' }}</td>
                    <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Né(e) le:</strong> {{ $date_naissance }}</td>
                </tr>
                <tr>
                    <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Lieu de naissance:</strong> {{ $eleve->lieu_naissance }}</td>
                    <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Matricule:</strong> {{ $eleve->matricule }}</td>
                </tr>
                <tr>
                    <td colspan="2" style="padding:5px 8px;"><strong>Adresse:</strong> {{ $eleve->adresse }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- Responsables légaux --}}
<div style="background:{{ \App\Support\PdfTheme::primaire() }}; color:#fff; padding:4px 8px; font-weight:bold; font-size:12px; text-transform:uppercase; border:1px solid {{ \App\Support\PdfTheme::primaire() }};">
    Responsables légaux
</div>
<table style="width:100%; border-collapse:collapse; font-size:12px; border:1px solid {{ \App\Support\PdfTheme::tertiaire() }}; border-top:none; margin-bottom:14px;">
    <tr>
        <td colspan="2" style="padding:5px 8px; background:{{ \App\Support\PdfTheme::fond() }}; color:{{ \App\Support\PdfTheme::secondaire() }}; font-weight:bold; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};">Père</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; width:50%; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Nom:</strong> {{ $pere['nom'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Prénom:</strong> {{ $pere['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Contact:</strong> {{ $pere['telephone'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Adresse:</strong> {{ $pere['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Profession:</strong> {{ $pere['profession'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Situation matrimoniale:</strong> {{ $pere['situation_matrimoniale'] ?? '-' }}</td>
    </tr>

    <tr>
        <td colspan="2" style="padding:5px 8px; background:{{ \App\Support\PdfTheme::fond() }}; color:{{ \App\Support\PdfTheme::secondaire() }}; font-weight:bold; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};">Mère</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Nom:</strong> {{ $mere['nom'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Prénom:</strong> {{ $mere['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Contact:</strong> {{ $mere['telephone'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Adresse:</strong> {{ $mere['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Profession:</strong> {{ $mere['profession'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Situation matrimoniale:</strong> {{ $mere['situation_matrimoniale'] ?? '-' }}</td>
    </tr>

    <tr>
        <td colspan="2" style="padding:5px 8px; background:{{ \App\Support\PdfTheme::fond() }}; color:{{ \App\Support\PdfTheme::secondaire() }}; font-weight:bold; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};">Tuteur/Tutrice</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Nom:</strong> {{ $tuteur['nom'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Prénom:</strong> {{ $tuteur['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Contact:</strong> {{ $tuteur['telephone'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Adresse:</strong> {{ $tuteur['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px;"><strong>Profession:</strong> {{ $tuteur['profession'] ?? '-' }}</td>
        <td style="padding:5px 8px;"><strong>Situation matrimoniale:</strong> {{ $tuteur['situation_matrimoniale'] ?? '-' }}</td>
    </tr>
</table>

{{-- Santé --}}
<div style="background:{{ \App\Support\PdfTheme::primaire() }}; color:#fff; padding:4px 8px; font-weight:bold; font-size:12px; text-transform:uppercase; border:1px solid {{ \App\Support\PdfTheme::primaire() }};">
    Informations sur la santé de l'élève
</div>
<table style="width:100%; border-collapse:collapse; font-size:12px; border:1px solid {{ \App\Support\PdfTheme::tertiaire() }}; border-top:none;">
    <tr>
        <td style="padding:5px 8px; width:50%; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Groupe sanguin:</strong> {{ $sante['groupe'] ?? $sante['groupe_sanguin'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid {{ \App\Support\PdfTheme::BORDURE }};"><strong>Problèmes de santé importants:</strong> {{ $sante['problemes'] ?? $sante['maladies_chroniques'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px;"><strong>Restrictions d'activités:</strong> {{ $sante['restrictions'] ?? $sante['allergies'] ?? '-' }}</td>
        <td style="padding:5px 8px;"><strong>Médicaments pris régulièrement:</strong> {{ $sante['medicaments'] ?? '-' }}</td>
    </tr>
</table>
