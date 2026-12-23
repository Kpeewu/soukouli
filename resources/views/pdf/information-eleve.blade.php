<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 1.2cm 1cm; }
        body { font-size: 12px; }
    </style>
</head>
<body>
    @include('pdf.partials.fiche-information-eleve', [
        'eleve' => $eleve,
        'logo' => $logo,
        'school' => $school,
        'photo_passeport' => $photo_passeport,
    ])
</body>
</html>
