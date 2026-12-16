<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 1.5cm 1cm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: 12px; }
        .header { width: 100%; overflow: hidden; margin-bottom: 10px; }
        .header .left { float: left; width: 50%; }
        .header .right { float: right; width: 50%; text-align: right; }
        .logo-wrap { text-align: center; margin: 10px 0; }
        .logo-wrap img { height: 60px; }
        h1 { text-align: center; font-size: 20px; margin: 10px 0 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 6px; }
        th { text-align: center; }
        td.num, td.sexe { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="left">
            <strong>Complexe Privé Laïque<br>MON AVENIR</strong><br>
            Travail-Discipline-Succès<br>
            BP 68: Sokodé - Togo
        </div>
        <div class="right">
            <strong>République Togolaise</strong><br>
            Travail -Liberté-Patrie<br>
            <strong>Année Scolaire: {{ $annee->annee }}</strong>
        </div>
    </div>

    <div class="logo-wrap">
        <img src="{{ $logo }}">
    </div>

    <h1>Liste des élèves de {{ $classe->nom }}</h1>

    <table>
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
            @php $i = 1; @endphp
            @foreach ($eleves as $eleve)
                <tr>
                    <td class="num">{{ $i++ }}</td>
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
