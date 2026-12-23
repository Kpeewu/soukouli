<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 1.2cm 1cm; }
        body { font-size: 11px; }
        .doc-titre { font-size: 17px; margin: 8px 0 12px; }
        table.doc-table th { text-align: center; }
        td.num, td.sexe { text-align: center; }
    </style>
</head>
<body>
    <x-pdf.entete :school="$school" :logo="$logo">
        <x-slot:droite>
            <x-pdf.republique :annee="$annee->annee ?? null" />
        </x-slot:droite>
    </x-pdf.entete>

    <x-pdf.titre :sous-titre="'Effectif : ' . $eleves->count()">Liste des élèves de {{ $classe->nom }}</x-pdf.titre>

    <table class="doc-table grille">
        <thead>
            <tr>
                <th style="width:4%;">N°</th>
                <th style="width:28%;">Nom</th>
                <th style="width:28%;">Prénom</th>
                <th style="width:8%;">Sexe</th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($eleves->values() as $i => $eleve)
                <tr class="{{ $i % 2 ? 'alt' : '' }}">
                    <td class="num">{{ $i + 1 }}</td>
                    <td>{{ $eleve->nom }}</td>
                    <td>{{ $eleve->prenom }}</td>
                    <td class="sexe">{{ $eleve->sexe }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
