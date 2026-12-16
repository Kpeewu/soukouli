@php
    $timestamp = strtotime($eleve->date_naissance);
    $date_naissance = $timestamp ? date('d-m-Y', $timestamp) : '-';
    $pere = $eleve->pere ?? [];
    $mere = $eleve->mere ?? [];
    $tuteur = $eleve->contact_tuteur ?? [];
    $sante = $eleve->sante ?? [];
    $photoSrc = (!empty($eleve->profil) && is_file(public_path('/storage/' . $eleve->profil)))
        ? public_path('/storage/' . $eleve->profil)
        : $photo_passeport;
@endphp

<div style="width:100%; overflow:hidden; margin-bottom:10px;">
    <div style="float:left; width:20%;">
        <img src="{{ $logo }}" style="height:70px;">
    </div>
    <div style="float:right; width:75%; text-align:right;">
        <div style="font-size:22px; font-weight:bold;">Fiche d'information</div>
        <div style="font-size:11px;">{{ $school['full_name'] }}</div>
    </div>
</div>

<table style="width:100%; border-collapse:collapse; margin-top:10px;">
    <tr>
        <td style="width:30%; vertical-align:top; text-align:center;">
            <img src="{{ $photoSrc }}" style="height:170px;">
        </td>
        <td style="width:70%; vertical-align:top;">
            <table style="width:100%; border:1px solid #000; border-collapse:collapse; font-size:13px;">
                <tr><td style="padding:4px;"><strong><u>Informations générales</u></strong></td></tr>
                <tr><td style="padding:4px;"><strong>Nom:</strong> {{ $eleve->nom }}</td></tr>
                <tr><td style="padding:4px;"><strong>Prénom:</strong> {{ $eleve->prenom }}</td></tr>
                <tr><td style="padding:4px;"><strong>Sexe:</strong> {{ $eleve->sexe === 'M' ? 'Masculin' : 'Féminin' }}</td></tr>
                <tr><td style="padding:4px;"><strong>Date de Naissance:</strong> {{ $date_naissance }}</td></tr>
                <tr><td style="padding:4px;"><strong>Lieu de Naissance:</strong> {{ $eleve->lieu_naissance }}</td></tr>
                <tr><td style="padding:4px;"><strong>Adresse:</strong> {{ $eleve->adresse }}</td></tr>
                <tr><td style="padding:4px;"><strong>Matricule:</strong> {{ $eleve->matricule }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table style="width:100%; border:1px solid #000; border-collapse:collapse; font-size:13px; margin-top:12px;">
    <tr><td colspan="2" style="padding:4px;"><strong><u>Responsables légaux</u></strong></td></tr>

    <tr><td colspan="2" style="padding:4px;"><strong>Père</strong></td></tr>
    <tr>
        <td style="padding:4px; width:50%;"><strong>Nom:</strong> {{ $pere['nom'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Prénom:</strong> {{ $pere['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Contact:</strong> {{ $pere['telephone'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Adresse:</strong> {{ $pere['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Profession:</strong> {{ $pere['profession'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Situation Matrimoniale:</strong> {{ $pere['situation_matrimoniale'] ?? '-' }}</td>
    </tr>

    <tr><td colspan="2" style="padding:4px;"><strong>Mère</strong></td></tr>
    <tr>
        <td style="padding:4px;"><strong>Nom:</strong> {{ $mere['nom'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Prénom:</strong> {{ $mere['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Contact:</strong> {{ $mere['telephone'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Adresse:</strong> {{ $mere['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Profession:</strong> {{ $mere['profession'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Situation Matrimoniale:</strong> {{ $mere['situation_matrimoniale'] ?? '-' }}</td>
    </tr>

    <tr><td colspan="2" style="padding:4px;"><strong>Tuteur/Tutrice</strong></td></tr>
    <tr>
        <td style="padding:4px;"><strong>Nom:</strong> {{ $tuteur['nom'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Prénom:</strong> {{ $tuteur['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Contact:</strong> {{ $tuteur['telephone'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Adresse:</strong> {{ $tuteur['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Profession:</strong> {{ $tuteur['profession'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Situation Matrimoniale:</strong> {{ $tuteur['situation_matrimoniale'] ?? '-' }}</td>
    </tr>
</table>

<table style="width:100%; border:1px solid #000; border-collapse:collapse; font-size:13px; margin-top:12px;">
    <tr><td colspan="2" style="padding:4px;"><strong><u>Informations sur la santé de l'élève</u></strong></td></tr>
    <tr>
        <td style="padding:4px; width:50%;"><strong>Groupe Sanguin:</strong> {{ $sante['groupe'] ?? $sante['groupe_sanguin'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Problème de santé importants:</strong> {{ $sante['problemes'] ?? $sante['maladies_chroniques'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:4px;"><strong>Restrictions d'activités:</strong> {{ $sante['restrictions'] ?? $sante['allergies'] ?? '-' }}</td>
        <td style="padding:4px;"><strong>Médicaments pris régulièrement:</strong> {{ $sante['medicaments'] ?? '-' }}</td>
    </tr>
</table>
