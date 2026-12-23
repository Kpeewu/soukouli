<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Vérification de reçu — {{ \App\Models\Setting::get('school_name', config('app.name')) }}</title>
    <x-theme.head fichier="oneui.css" />
</head>
<body class="bg-body-light">
    <div class="container py-5" style="max-width: 640px;">
        <div class="text-center mb-4">
            <img src="{{ \App\Models\Setting::getLogoUrl() }}" alt="Logo" style="max-height: 80px;">
            <h1 class="h4 mt-3 mb-0">{{ \App\Models\Setting::getSchoolFullName() }}</h1>
            <p class="text-muted">Vérification d'un reçu de paiement</p>
        </div>

        <div class="block block-rounded">
            <div class="block-content pb-3">
                @if ($recu)
                    @php $paiement = $recu->paiement; $eleve = $paiement->eleve; @endphp
                    @if ($recu->annule)
                        <div class="alert alert-danger d-flex align-items-center">
                            <i class="fa fa-exclamation-triangle fa-2x mr-3"></i>
                            <div>
                                <strong>Reçu authentique mais ANNULÉ.</strong><br>
                                Ce reçu a été émis par l'établissement puis annulé : il n'a plus de valeur.
                                @if ($recu->motif_annulation)<br><small>Motif : {{ $recu->motif_annulation }}</small>@endif
                            </div>
                        </div>
                    @else
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="fa fa-check-circle fa-2x mr-3"></i>
                            <div><strong>Reçu authentique.</strong><br>Il a bien été émis par l'établissement. Vérifiez que les informations ci-dessous correspondent au document.</div>
                        </div>
                    @endif
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" style="width: 45%;">Numéro</td><td class="font-w600">{{ $recu->numero }}</td></tr>
                        <tr><td class="text-muted">Élève</td><td>{{ mb_strtoupper((string) $eleve?->nom) }} {{ $eleve?->prenom }}</td></tr>
                        @if ($eleve?->matricule)
                            <tr><td class="text-muted">Matricule</td><td>{{ $eleve->matricule }}</td></tr>
                        @endif
                        <tr>
                            <td class="text-muted">Désignation</td>
                            <td>{{ $paiement->configurationFrais->typeFrais->nom ?? $paiement->motif }}@if ($paiement->tranche) — {{ $paiement->tranche->nom }}@endif</td>
                        </tr>
                        <tr><td class="text-muted">Montant</td><td class="font-w600">{{ number_format($paiement->montant, 0, ' ', ' ') }} FCFA</td></tr>
                        <tr><td class="text-muted">Émis le</td><td>{{ $recu->date_emission->format('d/m/Y à H:i') }}</td></tr>
                        @if ($recu->comptable)
                            <tr><td class="text-muted">Émis par</td><td>{{ $recu->comptable->nomAvecRole() }}</td></tr>
                        @endif
                    </table>
                @else
                    <div class="alert alert-danger d-flex align-items-center mb-0">
                        <i class="fa fa-times-circle fa-2x mr-3"></i>
                        <div><strong>Reçu introuvable.</strong><br>Ce lien ne correspond à aucun reçu émis par l'établissement.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
