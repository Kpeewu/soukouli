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

{{-- En-tête établissement --}}
<table style="width:100%; border-collapse:collapse; margin-bottom:8px;">
    <tr>
        <td style="width:18%; vertical-align:middle;">
            <img src="{{ $logo }}" style="height:75px;">
        </td>
        <td style="width:82%; vertical-align:middle; text-align:center;">
            <div style="font-size:16px; font-weight:bold; text-transform:uppercase;">{{ $school['type'] }} {{ $school['name'] }}</div>
            <div style="font-size:10px; margin-top:2px;">{{ $school['motto'] }}</div>
            <div style="font-size:10px;">{{ $school['address'] }}</div>
            @if(!empty($school['phone']) || !empty($school['email']))
                <div style="font-size:10px;">
                    @if(!empty($school['phone']))Tél: {{ $school['phone'] }}@endif
                    @if(!empty($school['phone']) && !empty($school['email'])) &middot; @endif
                    {{ $school['email'] ?? '' }}
                </div>
            @endif
        </td>
    </tr>
</table>
<div style="border-top:2px solid #000;"></div>
<div style="text-align:center; font-size:15px; font-weight:bold; text-transform:uppercase; margin:10px 0 16px;">
    Fiche d'information de l'élève
</div>

{{-- Photo + informations générales --}}
<table style="width:100%; border-collapse:collapse; margin-bottom:14px;">
    <tr>
        <td style="width:28%; vertical-align:top; text-align:center;">
            <div style="border:1px solid #999; padding:4px; display:inline-block;">
                <img src="{{ $photoSrc }}" style="height:160px;">
            </div>
        </td>
        <td style="width:72%; vertical-align:top; padding-left:12px;">
            <div style="background:#e8e8e8; padding:4px 8px; font-weight:bold; font-size:12px; text-transform:uppercase; border:1px solid #999;">
                Informations générales
            </div>
            <table style="width:100%; border-collapse:collapse; font-size:12px; border:1px solid #999; border-top:none;">
                <tr>
                    <td style="padding:5px 8px; width:50%; border-bottom:1px solid #ddd;"><strong>Nom:</strong> {{ $eleve->nom }}</td>
                    <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Prénom:</strong> {{ $eleve->prenom }}</td>
                </tr>
                <tr>
                    <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Sexe:</strong> {{ $eleve->sexe === 'M' ? 'Masculin' : 'Féminin' }}</td>
                    <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Né(e) le:</strong> {{ $date_naissance }}</td>
                </tr>
                <tr>
                    <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Lieu de naissance:</strong> {{ $eleve->lieu_naissance }}</td>
                    <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Matricule:</strong> {{ $eleve->matricule }}</td>
                </tr>
                <tr>
                    <td colspan="2" style="padding:5px 8px;"><strong>Adresse:</strong> {{ $eleve->adresse }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- Responsables légaux --}}
<div style="background:#e8e8e8; padding:4px 8px; font-weight:bold; font-size:12px; text-transform:uppercase; border:1px solid #999;">
    Responsables légaux
</div>
<table style="width:100%; border-collapse:collapse; font-size:12px; border:1px solid #999; border-top:none; margin-bottom:14px;">
    <tr>
        <td colspan="2" style="padding:5px 8px; background:#f5f5f5; font-weight:bold; border-bottom:1px solid #ddd;">Père</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; width:50%; border-bottom:1px solid #ddd;"><strong>Nom:</strong> {{ $pere['nom'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Prénom:</strong> {{ $pere['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Contact:</strong> {{ $pere['telephone'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Adresse:</strong> {{ $pere['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Profession:</strong> {{ $pere['profession'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Situation matrimoniale:</strong> {{ $pere['situation_matrimoniale'] ?? '-' }}</td>
    </tr>

    <tr>
        <td colspan="2" style="padding:5px 8px; background:#f5f5f5; font-weight:bold; border-bottom:1px solid #ddd;">Mère</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Nom:</strong> {{ $mere['nom'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Prénom:</strong> {{ $mere['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Contact:</strong> {{ $mere['telephone'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Adresse:</strong> {{ $mere['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Profession:</strong> {{ $mere['profession'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Situation matrimoniale:</strong> {{ $mere['situation_matrimoniale'] ?? '-' }}</td>
    </tr>

    <tr>
        <td colspan="2" style="padding:5px 8px; background:#f5f5f5; font-weight:bold; border-bottom:1px solid #ddd;">Tuteur/Tutrice</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Nom:</strong> {{ $tuteur['nom'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Prénom:</strong> {{ $tuteur['prenom'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Contact:</strong> {{ $tuteur['telephone'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Adresse:</strong> {{ $tuteur['adresse'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px;"><strong>Profession:</strong> {{ $tuteur['profession'] ?? '-' }}</td>
        <td style="padding:5px 8px;"><strong>Situation matrimoniale:</strong> {{ $tuteur['situation_matrimoniale'] ?? '-' }}</td>
    </tr>
</table>

{{-- Santé --}}
<div style="background:#e8e8e8; padding:4px 8px; font-weight:bold; font-size:12px; text-transform:uppercase; border:1px solid #999;">
    Informations sur la santé de l'élève
</div>
<table style="width:100%; border-collapse:collapse; font-size:12px; border:1px solid #999; border-top:none;">
    <tr>
        <td style="padding:5px 8px; width:50%; border-bottom:1px solid #ddd;"><strong>Groupe sanguin:</strong> {{ $sante['groupe'] ?? $sante['groupe_sanguin'] ?? '-' }}</td>
        <td style="padding:5px 8px; border-bottom:1px solid #ddd;"><strong>Problèmes de santé importants:</strong> {{ $sante['problemes'] ?? $sante['maladies_chroniques'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="padding:5px 8px;"><strong>Restrictions d'activités:</strong> {{ $sante['restrictions'] ?? $sante['allergies'] ?? '-' }}</td>
        <td style="padding:5px 8px;"><strong>Médicaments pris régulièrement:</strong> {{ $sante['medicaments'] ?? '-' }}</td>
    </tr>
</table>
