<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 1.5cm 1cm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #000; }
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
