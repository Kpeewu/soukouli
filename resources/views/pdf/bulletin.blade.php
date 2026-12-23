<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 0.8cm 0.8cm; }
        body { font-size: 11px; }
    </style>
</head>
<body>
    @include('pdf.bulletin.entete', ['eleve' => $eleve, 'classe' => $classe, 'trimestre' => $trimestre, 'school' => $school, 'logo' => $logo])

    @include('pdf.bulletin.corps', [
        'lignes' => $lignes,
        'moyennes_trimestres' => $moyennes_trimestres,
        'moyenne_lettre' => $moyenne_lettre,
        'classe' => $classe,
        'trimestre' => $trimestre,
        'moyenne_annuelle' => $moyenne_annuelle,
        'assiduite' => $assiduite,
        'directeur' => $directeur,
        'school' => $school,
        'cachet' => $cachet ?? null,
        'signature' => $signature ?? null,
    ])
</body>
</html>
