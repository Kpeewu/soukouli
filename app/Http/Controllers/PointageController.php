<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\AssiduiteNotifier;
use App\Models\Cycle;
use App\Models\Pointage;
use App\Models\Professeur;
use App\Models\SeanceEmploiDuTemps;
use App\Services\PointageService;
use App\Traits\FiltersByCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PointageController extends Controller
{
    use FiltersByCycle;

    public function __construct(private PointageService $pointageService)
    {
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->isComptable() && !$user->isSecretaire() && !$user->isDirecteur()) {
            abort(403);
        }

        $cycle = $this->resolveRequestedCycle($request);
        $moisCourant = now()->startOfMonth();

        $professeurs = Professeur::where('type', Professeur::TYPE_VACATAIRE)
            ->with('cours.horaires')
            ->when($cycle, fn ($q) => $q->forCycle($cycle->id))
            ->get();

        $lignes = $professeurs->map(function ($professeur) use ($moisCourant) {
            $bilan = $this->pointageService->bilanMois($professeur, $moisCourant);

            return [
                'professeur' => $professeur,
                'heures_hebdo' => $professeur->heures_hebdomadaires,
                'heures_validees' => $bilan['heures_validees_present'],
                'heures_en_attente' => $bilan['heures_en_attente'],
                'nb_en_attente' => $bilan['nb_pointages_en_attente'],
                'salaire_calcule' => $bilan['salaire_calcule'],
            ];
        });

        $showCycleFilter = $user->hasRole('directeur_general')
            || $user->hasRole('comptable_general')
            || $user->hasRole('secretaire_general');

        return view('pointage.index', [
            'lignes' => $lignes,
            'mois' => $moisCourant,
            'cycles' => $showCycleFilter ? Cycle::orderBy('ordre')->get() : collect(),
            'selectedCycleId' => $cycle?->id,
            'showCycleFilter' => $showCycleFilter,
            'canEdit' => $user->isComptable() || $user->isSecretaire(),
        ]);
    }

    public function saisie(Request $request, Professeur $professeur)
    {
        $this->authorizePointageAccess($professeur);

        if ($professeur->type !== Professeur::TYPE_VACATAIRE) {
            abort(403, 'Le pointage concerne uniquement les enseignants vacataires.');
        }

        $semaine = $request->query('semaine');
        $lundi = $semaine ? Carbon::parse($semaine)->startOfWeek() : now()->startOfWeek();

        if ($lundi->isAfter(now()->startOfWeek())) {
            $lundi = now()->startOfWeek();
        }

        $donneesSemaine = $this->pointageService->seancesDeLaSemaine($professeur, $lundi);

        $user = Auth::user();
        $canValidate = $user->isComptable() || $user->isSecretaire();

        $pointagesEnAttente = collect();
        if ($canValidate) {
            $pointagesEnAttente = Pointage::pourProfesseur($professeur->id)
                ->where('valide', false)
                ->with('seance.cours.matiere', 'seance.cours.classe')
                ->orderBy('date')
                ->get();
        }

        return view('pointage.saisie', [
            'professeur' => $professeur,
            'semaine' => $donneesSemaine,
            'lundi' => $lundi,
            'samedi' => $lundi->copy()->addDays(5),
            'canEdit' => $this->canEditPointage($professeur),
            'canValidate' => $canValidate,
            'pointagesEnAttente' => $pointagesEnAttente,
            'estSonPropreProfil' => $this->estSonPropreProfil($professeur),
        ]);
    }

    public function store(Request $request, Professeur $professeur)
    {
        if (!$this->canEditPointage($professeur)) {
            abort(403);
        }

        $validated = $request->validate([
            'semaine_lundi' => 'required|date',
            'pointages' => 'required|array',
            'pointages.*.statut' => 'required|in:present,absent',
            'pointages.*.commentaire' => 'nullable|string|max:500',
        ]);

        $lundi = Carbon::parse($validated['semaine_lundi'])->startOfWeek();

        $dateParJour = [
            'lundi' => $lundi->copy()->toDateString(),
            'mardi' => $lundi->copy()->addDay()->toDateString(),
            'mercredi' => $lundi->copy()->addDays(2)->toDateString(),
            'jeudi' => $lundi->copy()->addDays(3)->toDateString(),
            'vendredi' => $lundi->copy()->addDays(4)->toDateString(),
            'samedi' => $lundi->copy()->addDays(5)->toDateString(),
        ];

        $user = Auth::user();
        $autoValider = $user->isComptable() || $user->isSecretaire();

        $count = $this->pointageService->enregistrerPointagesEnMasse(
            $validated['pointages'],
            $dateParJour,
            $user,
            $autoValider
        );

        if (!$autoValider) {
            app(AssiduiteNotifier::class)->pointagesEnAttente($professeur, $count, $lundi);
        }

        $message = $autoValider
            ? "$count pointage(s) enregistré(s) et validé(s)."
            : "$count pointage(s) enregistré(s), en attente de validation.";

        return redirect()->route('pointage.saisie', [
            'professeur' => $professeur,
            'semaine' => $lundi->toDateString(),
        ])->with('notification', ['type' => 'success', 'message' => $message]);
    }

    public function valider(Request $request, Professeur $professeur)
    {
        $user = Auth::user();

        if (!$user->isComptable() && !$user->isSecretaire()) {
            abort(403, 'Seuls les comptables et secrétaires peuvent valider les pointages.');
        }

        if (!$this->canAccessProfesseur($professeur)) {
            abort(403);
        }

        $validated = $request->validate([
            'pointage_ids' => 'required|array',
            'pointage_ids.*' => 'integer|exists:pointages,id',
        ]);

        $ids = collect($validated['pointage_ids'])
            ->filter(function ($id) use ($professeur) {
                return Pointage::where('id', $id)->where('professeur_id', $professeur->id)->exists();
            })
            ->all();

        $count = $this->pointageService->validerPointages($ids, $user);

        app(AssiduiteNotifier::class)->pointagesValides($professeur, $count);

        return redirect()->back()
            ->with('notification', ['type' => 'success', 'message' => "$count pointage(s) validé(s)."]);
    }

    public function bilanMensuel(Request $request, Professeur $professeur)
    {
        $this->authorizePointageAccess($professeur);

        if ($professeur->type !== Professeur::TYPE_VACATAIRE) {
            abort(403, 'Le bilan de pointage concerne uniquement les enseignants vacataires.');
        }

        $moisParam = $request->query('mois');
        $mois = $moisParam ? Carbon::createFromFormat('Y-m', $moisParam)->startOfMonth() : now()->startOfMonth();

        if ($mois->isAfter(now()->startOfMonth())) {
            $mois = now()->startOfMonth();
        }

        $bilan = $this->pointageService->bilanMois($professeur, $mois);

        $pointagesDuMois = Pointage::pourProfesseur($professeur->id)
            ->pourMois($mois)
            ->with('seance.cours.matiere', 'seance.cours.classe', 'saisiPar', 'validePar')
            ->orderBy('date')
            ->get();

        return view('pointage.bilan', [
            'professeur' => $professeur,
            'mois' => $mois,
            'bilan' => $bilan,
            'pointages' => $pointagesDuMois,
            'estSonPropreProfil' => $this->estSonPropreProfil($professeur),
        ]);
    }

    private function authorizePointageAccess(Professeur $professeur): void
    {
        $user = Auth::user();

        if ($this->estSonPropreProfil($professeur)) {
            return;
        }

        if ($user->isComptable() || $user->isSecretaire() || $user->isDirecteur()) {
            if (!$this->canAccessProfesseur($professeur)) {
                abort(403, 'Vous n\'avez pas accès à ce professeur.');
            }
            return;
        }

        abort(403);
    }

    private function canEditPointage(Professeur $professeur): bool
    {
        $user = Auth::user();

        if ($user->isComptable() || $user->isSecretaire()) {
            return $this->canAccessProfesseur($professeur);
        }

        return $this->estSonPropreProfil($professeur);
    }

    private function estSonPropreProfil(Professeur $professeur): bool
    {
        $user = Auth::user();
        return $user->isProfesseur()
            && $user->professeur
            && $user->professeur->id === $professeur->id
            && $professeur->type === Professeur::TYPE_VACATAIRE;
    }
}
