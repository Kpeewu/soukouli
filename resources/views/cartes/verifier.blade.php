<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Vérification de carte scolaire — {{ \App\Models\Setting::get('school_name', config('app.name')) }}</title>
    <x-theme.head fichier="oneui.css" />
</head>
<body class="bg-body-light">
    <div class="container py-5" style="max-width: 640px;">
        <div class="text-center mb-4">
            <img src="{{ \App\Models\Setting::getLogoUrl() }}" alt="Logo" style="max-height: 80px;">
            <h1 class="h4 mt-3 mb-0">{{ \App\Models\Setting::getSchoolFullName() }}</h1>
            <p class="text-muted">Vérification d'une carte scolaire</p>
        </div>

        <div class="block block-rounded">
            <div class="block-content pb-3">
                @if ($statut === \App\Services\CarteEtudiantService::VALIDE)
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fa fa-check-circle fa-2x mr-3"></i>
                        <div><strong>Carte valide.</strong><br>Cet élève est inscrit pour l'année scolaire {{ $annee->annee }}.</div>
                    </div>
                @elseif ($statut === \App\Services\CarteEtudiantService::EXPIREE)
                    <div class="alert alert-warning d-flex align-items-center">
                        <i class="fa fa-exclamation-triangle fa-2x mr-3"></i>
                        <div><strong>Carte expirée.</strong><br>L'année scolaire {{ $annee->annee }} est terminée : cette carte n'est plus valable.</div>
                    </div>
                @elseif ($statut === \App\Services\CarteEtudiantService::NON_INSCRIT)
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="fa fa-times-circle fa-2x mr-3"></i>
                        <div><strong>Carte non valide.</strong><br>Cet élève n'est pas inscrit pour l'année scolaire {{ $annee->annee }}.</div>
                    </div>
                @else
                    <div class="alert alert-danger d-flex align-items-center mb-0">
                        <i class="fa fa-times-circle fa-2x mr-3"></i>
                        <div><strong>Carte introuvable.</strong><br>Ce lien ne correspond à aucune carte délivrée par l'établissement.</div>
                    </div>
                @endif

                @if ($eleve)
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" style="width: 45%;">Élève</td><td class="font-w600">{{ mb_strtoupper($eleve->nom) }} {{ $eleve->prenom }}</td></tr>
                        <tr><td class="text-muted">Matricule</td><td>{{ $eleve->matricule }}</td></tr>
                        @if ($classe)
                            <tr><td class="text-muted">Classe</td><td>{{ $classe->nom }}</td></tr>
                        @endif
                        <tr><td class="text-muted">Année scolaire</td><td>{{ $annee->annee }}</td></tr>
                    </table>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
