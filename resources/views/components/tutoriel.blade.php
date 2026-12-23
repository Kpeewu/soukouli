{{-- Mode tutoriel : configuration lue par public/assets/js/tutoriel.js (visite guidée générique et animée). --}}
@auth
    @php
        $tutoUser = auth()->user();
        $tutoPage = \Illuminate\Support\Facades\Route::currentRouteName() ?? request()->path();
        $tutoPagesVues = $tutoUser->tutoriel_pages_vues ?? [];
        $tutoConfig = [
            'actif' => (bool) ($tutoUser->tutoriel_actif ?? false),
            'page' => $tutoPage,
            'pageVue' => in_array($tutoPage, $tutoPagesVues, true),
            'premiereVisite' => count($tutoPagesVues) === 0,
            'prenom' => $tutoUser->prenom ?: $tutoUser->nomComplet(),
            'role' => [
                'famille' => $tutoUser->familleRole(),
                'libelle' => $tutoUser->roleLabelAccorde(),
                'cycle' => $tutoUser->cycleDuRole()?->nom,
                'general' => $tutoUser->hasRole(['admin', 'directeur_general', 'comptable_general', 'secretaire_general', 'surveillant_general']),
                'vacataire' => $tutoUser->professeur?->type === \App\Models\Professeur::TYPE_VACATAIRE,
            ],
            'urls' => [
                'activer' => route('tutoriel.activer'),
                'desactiver' => route('tutoriel.desactiver'),
                'vu' => route('tutoriel.vu'),
            ],
            'csrf' => csrf_token(),
        ];
    @endphp
    <script>
        window.SoukouliTutoriel = Object.assign(window.SoukouliTutoriel || {}, @json($tutoConfig));
    </script>
@endauth
