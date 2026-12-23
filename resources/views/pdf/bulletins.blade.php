<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 0.8cm 0.8cm; }
        body { font-size: 11px; }
        .page-eleve { page-break-after: always; }
        .page-eleve:last-child { page-break-after: auto; }
    </style>
</head>
<body>
    @foreach ($bulletins as $bulletin)
        @php
            $eleve = $bulletin['eleve'];
            $eleveId = $eleve->id;
        @endphp
        <div class="page-eleve">
            @include('pdf.bulletin.entete', ['eleve' => $eleve, 'classe' => $classe, 'trimestre' => $trimestre, 'school' => $school, 'logo' => $logo])

            @include('pdf.bulletin.corps', [
                'lignes' => $bulletin[$eleveId],
                'moyennes_trimestres' => $bulletin['moyennes'],
                'moyenne_lettre' => $bulletin['moyenne_lettres'],
                'classe' => $classe,
                'trimestre' => $trimestre,
                'moyenne_annuelle' => $bulletin['moyenne_annuelle'],
                'assiduite' => $bulletin['assiduite'],
                'directeur' => $directeur,
                'school' => $school,
                'cachet' => $cachet ?? null,
                'signature' => $signature ?? null,
            ])
        </div>
    @endforeach
</body>
</html>
