<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Vérification d'attestation — {{ \App\Models\Setting::get('school_name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/oneui.css') }}">
</head>
<body class="bg-body-light">
    <div class="container py-5" style="max-width: 640px;">
        <div class="text-center mb-4">
            <img src="{{ \App\Models\Setting::getLogoUrl() }}" alt="Logo" style="max-height: 80px;">
            <h1 class="h4 mt-3 mb-0">{{ \App\Models\Setting::getSchoolFullName() }}</h1>
            <p class="text-muted">Vérification d'une attestation d'emploi</p>
        </div>

        <div class="block block-rounded">
            <div class="block-content pb-3">
                @if ($attestation)
                    @php $a = $attestation->snapshot; @endphp
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fa fa-check-circle fa-2x mr-3"></i>
                        <div><strong>Attestation authentique.</strong><br>Elle a bien été délivrée par l'établissement.</div>
                    </div>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" style="width: 45%;">Numéro</td><td class="font-w600">{{ $attestation->numero }}</td></tr>
                        <tr><td class="text-muted">Employé(e)</td><td>{{ ($a['civilite'] ?? null) === 'Mme' ? 'Mme' : 'M.' }} {{ mb_strtoupper((string) ($a['nom'] ?? '')) }} {{ $a['prenom'] ?? '' }}</td></tr>
                        <tr><td class="text-muted">Fonction</td><td>{{ $a['fonction'] ?? '' }}</td></tr>
                        @if (!empty($a['matricule']))
                            <tr><td class="text-muted">Matricule</td><td>{{ $a['matricule'] }}</td></tr>
                        @endif
                        <tr><td class="text-muted">Délivrée le</td><td>{{ $attestation->generated_at->format('d/m/Y à H:i') }}</td></tr>
                        <tr><td class="text-muted">Signataire</td><td>{{ $a['signataire_nom'] ?? '' }}, {{ mb_strtolower(preg_replace('/^(Le|La) /', '', $a['signataire_titre'] ?? '')) }}</td></tr>
                    </table>
                @else
                    <div class="alert alert-danger d-flex align-items-center mb-0">
                        <i class="fa fa-times-circle fa-2x mr-3"></i>
                        <div><strong>Attestation introuvable.</strong><br>Ce lien ne correspond à aucune attestation délivrée par l'établissement.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
