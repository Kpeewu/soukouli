<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 1cm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; }
        .carte {
            display: inline-block;
            width: 8.5cm;
            height: 6.1cm;
            border: 1px solid #000;
            box-sizing: border-box;
            padding: 3mm;
            margin: 0 4mm 4mm 0;
            text-align: center;
            vertical-align: top;
        }
        .carte img.logo { height: 1.3cm; }
        .carte-ecole { font-size: 12px; font-weight: bold; margin-top: 1mm; }
        .carte-titre { font-size: 9px; font-weight: bold; margin: 1mm 0; }
        .carte-corps { width: 100%; margin-top: 2mm; border-collapse: collapse; }
        .carte-corps td { vertical-align: top; font-size: 11px; text-align: left; }
        .carte-photo { width: 2.8cm; }
        .carte-photo img { height: 2.5cm; }
        .carte-directeur { font-size: 8px; margin-top: 2mm; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php $anneeLabel = $annee->annee ?? ''; @endphp

    @foreach ($eleves->chunk(8) as $page)
        <div>
            @foreach ($page as $eleve)
                @php
                    $timestamp = strtotime($eleve->date_naissance);
                    $dateNaissance = $timestamp ? date('d-m-Y', $timestamp) : '-';
                    $directeurLigne = $directeur
                        ? $directeur->accordTitre('Le Directeur', 'La Directrice') . ': ' . trim(($directeur->prenom ?? '') . ' ' . ($directeur->nom ?? ''))
                        : '';
                    $photoSrc = (!empty($eleve->profil) && is_file(public_path('/storage/' . $eleve->profil)))
                        ? public_path('/storage/' . $eleve->profil)
                        : $photo_passeport;
                @endphp
                <div class="carte">
                    <img class="logo" src="{{ $logo }}">
                    <div class="carte-ecole">{{ $school['name'] }}</div>
                    <div class="carte-titre">CARTE D'IDENTITE SCOLAIRE &#8211; {{ $anneeLabel }}</div>
                    <table class="carte-corps">
                        <tr>
                            <td class="carte-photo"><img src="{{ $photoSrc }}"></td>
                            <td>
                                <strong>{{ $eleve->nom }} {{ $eleve->prenom }}</strong><br>
                                Matricule: {{ $eleve->matricule }}<br>
                                Classe: {{ $classe->nom }}<br>
                                Né(e) le: {{ $dateNaissance }}
                            </td>
                        </tr>
                    </table>
                    <div class="carte-directeur">{{ $directeurLigne }}</div>
                </div>
            @endforeach
        </div>
        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
