<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <x-pdf.styles />
    <style>
        @page { margin: 1.2cm 1cm; }
        body { font-size: 12px; }
        .page-eleve { page-break-after: always; }
        .page-eleve:last-child { page-break-after: auto; }
    </style>
</head>
<body>
    @foreach ($eleves as $eleve)
        <div class="page-eleve">
            @include('pdf.partials.fiche-information-eleve', [
                'eleve' => $eleve,
                'logo' => $logo,
                'school' => $school,
                'photo_passeport' => $photo_passeport,
            ])
        </div>
    @endforeach
</body>
</html>
