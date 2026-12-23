<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    @php use App\Support\PdfTheme as T; @endphp
    <style>
        @page { margin: 0.4cm 0; }
        body { font-size: 7px; }

        /* Une ligne par eleve : recto a gauche, verso a droite (5 eleves par page) */
        table.grille { margin: 0 auto; border-collapse: separate; border-spacing: 4mm 2.5mm; }
        table.grille td.cellule { width: 8.56cm; height: 5.4cm; padding: 0; vertical-align: top; }

        /* Format carte d'identite ISO ID-1 : 85,6 x 54 mm */
        .carte { width: 8.56cm; height: 5.4cm; border: 1px solid {{ T::tertiaire() }}; border-radius: 5px; overflow: hidden; }
        .bandeau { background: {{ T::primaire() }}; color: #fff; height: 1cm; padding: 0 3mm; }
        .bandeau table { width: 100%; height: 1cm; }
        .bandeau td { vertical-align: middle; }
        .bandeau img.logo { height: 0.75cm; background: #fff; border-radius: 3px; padding: 1px; }
        .bandeau .ecole { font-size: 9.5px; font-weight: bold; text-transform: uppercase; }
        .bandeau .devise { font-size: 6px; }
        .bandeau td.titre { text-align: right; font-size: 6.5px; font-weight: bold; line-height: 1.3; letter-spacing: 0.3px; }

        /* Recto */
        table.corps { width: 100%; margin-top: 2.5mm; }
        table.corps td { vertical-align: top; }
        td.photo { width: 2.35cm; padding-left: 3mm; }
        td.photo img { width: 2.1cm; height: 2.8cm; border: 1.5px solid {{ T::tertiaire() }}; }
        td.infos { padding: 0 3mm 0 2mm; line-height: 1.55; font-size: 7.5px; }
        td.infos .nom { font-size: 9.5px; font-weight: bold; color: {{ T::secondaireFonce() }}; margin-bottom: 1mm; }
        .label { color: {{ T::TEXTE_DISCRET }}; }
        table.pied { width: 100%; margin-top: 1mm; border-top: 1px solid {{ T::BORDURE }}; }
        table.pied td { vertical-align: middle; padding: 0 3mm; }
        td.fait { font-size: 6.5px; line-height: 1.4; color: {{ T::secondaire() }}; }
        .carte .zone-signature { position: relative; width: 3cm; height: 1.15cm; margin: 0; }
        .carte .zone-signature img.cachet { left: 0.2cm; top: 0; height: 1.1cm; }
        .carte .zone-signature img.signature { left: 0.9cm; top: 0.1cm; height: 0.9cm; max-width: 2cm; }

        /* Verso */
        td.verso-infos { padding: 0 2mm 0 3mm; line-height: 1.5; font-size: 7px; }
        td.verso-infos .bloc { margin-bottom: 1.6mm; }
        td.verso-infos .titre-bloc { color: {{ T::primaire() }}; font-size: 6px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; }
        td.verso-infos .valeur { font-size: 7.5px; color: {{ T::secondaireFonce() }}; }
        td.qr { width: 2.5cm; text-align: center; padding-right: 3mm; }
        td.qr img { width: 2.1cm; height: 2.1cm; }
        td.qr .legende { font-size: 5.5px; color: {{ T::secondaire() }}; line-height: 1.3; margin-top: 0.5mm; }
        .mention { font-size: 5.5px; color: {{ T::TEXTE_DISCRET }}; text-align: center; border-top: 1px solid {{ T::BORDURE }}; margin: 1.2mm 3mm 0; padding-top: 1mm; line-height: 1.35; }

        .saut { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $anneeLabel = $annee->annee ?? '';
        $nomEcole = \App\Models\Setting::getSchoolFullName();
        $dateProduction = now()->format('d/m/Y');
        $titreDirecteur = $directeur ? $directeur->accordTitre('Le Directeur', 'La Directrice') : 'Le Directeur';
        $nomDirecteur = $directeur ? trim(($directeur->prenom ?? '') . ' ' . ($directeur->nom ?? '')) : '';
        $pages = collect($cartes)->chunk(5);
    @endphp

    {{-- Une ligne par eleve : recto a gauche, verso a droite --}}
    @foreach ($pages as $page)
        <div @class(['saut' => !$loop->last])>
        <table class="grille">
            @foreach ($page as $c)
                <tr>
                    <td class="cellule">
                            @php
                                $eleve = $c['eleve'];
                                $ts = $eleve->date_naissance ? strtotime($eleve->date_naissance) : false;
                                $dateNaissance = $ts ? date('d/m/Y', $ts) : '-';
                                $sexe = strtoupper((string) $eleve->sexe) === 'F' ? 'Féminin' : 'Masculin';
                            @endphp
                            <div class="carte">
                                <div class="bandeau">
                                    <table><tr>
                                        <td style="width:1cm;"><img class="logo" src="{{ $logo }}"></td>
                                        <td>
                                            <div class="ecole">{{ $school['name'] }}</div>
                                            <div class="devise">{{ $school['motto'] }}</div>
                                        </td>
                                        <td class="titre">CARTE D'IDENTITÉ<br>SCOLAIRE<br>{{ $anneeLabel }}</td>
                                    </tr></table>
                                </div>
                                <table class="corps"><tr>
                                    <td class="photo"><img src="{{ $c['photo'] }}"></td>
                                    <td class="infos">
                                        <div class="nom">{{ mb_strtoupper($eleve->nom) }} {{ $eleve->prenom }}</div>
                                        <span class="label">Matricule :</span> {{ $eleve->matricule }}<br>
                                        <span class="label">Classe :</span> {{ $classe->nom }} &nbsp;<span class="label">Sexe :</span> {{ $sexe }}<br>
                                        <span class="label">Né(e) le :</span> {{ $dateNaissance }}@if ($eleve->lieu_naissance) <span class="label">à</span> {{ $eleve->lieu_naissance }}@endif<br>
                                        @if ($eleve->adresse)<span class="label">Adresse :</span> {{ $eleve->adresse }}@endif
                                    </td>
                                </tr></table>
                                <table class="pied"><tr>
                                    <td class="fait">
                                        Fait à {{ ucfirst(mb_strtolower($school['city'])) }}, le {{ $dateProduction }}<br>
                                        <strong>{{ $titreDirecteur }}</strong>@if ($nomDirecteur) · {{ $nomDirecteur }}@endif
                                    </td>
                                    <td style="width: 3cm;">
                                        <div class="zone-signature">
                                            @if ($cachet)<img class="cachet" src="{{ $cachet }}">@endif
                                            @if ($signature)<img class="signature" src="{{ $signature }}">@endif
                                        </div>
                                    </td>
                                </tr></table>
                            </div>
                    </td>
                    <td class="cellule">
                            @php $eleve = $c['eleve']; $aPrevenir = $c['aPrevenir']; @endphp
                            <div class="carte">
                                <div class="bandeau">
                                    <table><tr>
                                        <td style="width:1cm;"><img class="logo" src="{{ $logo }}"></td>
                                        <td>
                                            <div class="ecole" style="font-size:8px;">{{ $nomEcole }}</div>
                                            <div class="devise">{{ $school['motto'] }}</div>
                                        </td>
                                    </tr></table>
                                </div>
                                <table class="corps"><tr>
                                    <td class="verso-infos">
                                        <div class="bloc">
                                            <div class="titre-bloc">Adresse de l'établissement</div>
                                            <div class="valeur">{{ $school['bp'] }} {{ $school['city'] }} - {{ $school['country'] }}</div>
                                            @if (!empty($school['phone']))<div>Tél : {{ $school['phone'] }}</div>@endif
                                            @if (!empty($school['email']))<div>{{ $school['email'] }}</div>@endif
                                        </div>
                                        <div class="bloc">
                                            <div class="titre-bloc">Année académique</div>
                                            <div class="valeur"><strong>{{ $anneeLabel }}</strong></div>
                                        </div>
                                        <div class="bloc">
                                            <div class="titre-bloc">Personne à prévenir</div>
                                            @if ($aPrevenir)
                                                <div class="valeur"><strong>{{ $aPrevenir['nom'] }}</strong> ({{ $aPrevenir['lien'] }})</div>
                                                <div class="valeur">Tél : {{ $aPrevenir['telephone'] }}</div>
                                            @else
                                                <div class="valeur">Non renseignée</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="qr">
                                        <img src="{{ $c['qrCode'] }}">
                                        <div class="legende">Scannez pour vérifier<br>la validité de la carte</div>
                                    </td>
                                </tr></table>
                                <div class="mention">
                                    Cette carte est personnelle et n'est valable que pour l'année académique indiquée.<br>
                                    En cas de perte ou de découverte, merci de la rapporter à l'établissement.
                                </div>
                            </div>
                    </td>
                </tr>
            @endforeach
        </table>
        </div>
    @endforeach
</body>
</html>
