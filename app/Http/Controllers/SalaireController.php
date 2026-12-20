<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\SalaireNotifier;
use App\Models\Cycle;
use App\Models\HistoriqueSalaire;
use App\Models\Professeur;
use App\Models\User;
use App\Services\PointageService;
use App\Services\TaxeSalaireService;
use App\Support\RolePermissions;
use App\Traits\FiltersByCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalaireController extends Controller
{
    use FiltersByCycle;

    public function __construct(
        private PointageService $pointageService,
        private TaxeSalaireService $taxeSalaireService,
    ) {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $cycle = $this->resolveRequestedCycle($request);

        $query = Professeur::with('cours');
        if ($cycle) {
            $query->forCycle($cycle->id);
        }

        $staff = User::role(RolePermissions::staffRoleNames())
            ->get()
            ->filter(fn ($u) => $this->canAccessStaffUser($u));

        if ($cycle) {
            $staff = $staff->filter(fn ($u) => in_array($cycle->id, $u->getAccessibleCycleIds()));
        }

        $showCycleFilter = $user->hasRole('directeur_general')
            || $user->hasRole('comptable_general')
            || $user->hasRole('secretaire_general');

        return view('comptabilite.salaires.index', [
            'professeurs' => $query->get(),
            'staff' => $staff->values(),
            'cycles' => $showCycleFilter ? Cycle::orderBy('ordre')->get() : collect(),
            'selectedCycleId' => $cycle?->id,
            'showCycleFilter' => $showCycleFilter,
            'canEditSalaire' => $user->isComptable(),
        ]);
    }

    public function show(Professeur $professeur)
    {
        if (!$this->canAccessProfesseur($professeur)) {
            abort(403, "Vous n'avez pas accès à la gestion du salaire de ce professeur.");
        }

        $professeur->load('cours.classe', 'cours.matiere');

        $moisCourant = now()->startOfMonth();
        $semainesDansMois = $moisCourant->copy()->endOfMonth()->day / 7;

        $parClasse = $professeur->cours
            ->groupBy('classe_id')
            ->map(function ($coursDeLaClasse) use ($semainesDansMois) {
                $heuresSemaine = (float) $coursDeLaClasse->sum('heures_semaine');

                return [
                    'classe' => $coursDeLaClasse->first()->classe,
                    'heures_semaine' => $heuresSemaine,
                    'heures_mois' => $heuresSemaine * $semainesDansMois,
                    'cours' => $coursDeLaClasse->map(function ($c) use ($semainesDansMois) {
                        $heures = (float) $c->heures_semaine;

                        return [
                            'matiere' => $c->matiere,
                            'heures_semaine' => $heures,
                            'heures_mois' => $heures * $semainesDansMois,
                        ];
                    })->values(),
                ];
            })
            ->values();

        $bilanPointage = null;
        if ($professeur->type === Professeur::TYPE_VACATAIRE) {
            $bilanPointage = $this->pointageService->bilanMois($professeur, $moisCourant);
        }

        $heuresMoisPrevues = $professeur->heuresMensuellesPrevues($moisCourant);

        $detailFiscal = $professeur->type === Professeur::TYPE_PERMANENT
            ? $this->taxeSalaireService->calculerPour($professeur)
            : null;

        return view('comptabilite.salaires.show', [
            'professeur' => $professeur,
            'parClasse' => $parClasse,
            'heuresMoisPrevues' => $heuresMoisPrevues,
            'historique' => $professeur->historiqueSalaires()->with('modifiePar')->get(),
            'canEditSalaire' => Auth::user()->isComptable(),
            'bilanPointage' => $bilanPointage,
            'detailFiscal' => $detailFiscal,
        ]);
    }

    public function update(Request $request, Professeur $professeur)
    {
        if (!Auth::user()->isComptable() || !$this->canAccessProfesseur($professeur)) {
            abort(403, "Vous n'avez pas accès à la gestion du salaire de ce professeur.");
        }

        $validated = $request->validate([
            'type' => 'required|in:permanent,vacataire',
            'montant_salaire' => 'nullable|numeric|min:0',
            'personnes_a_charge' => 'nullable|integer|min:0|max:20',
        ]);

        $typeChange = $validated['type'] !== $professeur->type;
        $montantChange = (float) ($validated['montant_salaire'] ?? 0) !== (float) ($professeur->montant_salaire ?? 0);

        if ($typeChange || $montantChange) {
            HistoriqueSalaire::create([
                'professeur_id' => $professeur->id,
                'ancien_type' => $professeur->type,
                'nouveau_type' => $validated['type'],
                'ancien_montant' => $professeur->montant_salaire,
                'nouveau_montant' => $validated['montant_salaire'] ?? null,
                'modifie_par_id' => Auth::id(),
            ]);
        }

        $ancienMontant = $professeur->montant_salaire;

        $professeur->update(array_merge($validated, [
            'personnes_a_charge' => (int) ($validated['personnes_a_charge'] ?? 0),
            'marie' => $request->boolean('marie'),
        ]));

        if ($typeChange || $montantChange) {
            app(SalaireNotifier::class)->remunerationModifiee($professeur, $ancienMontant, $validated['montant_salaire'] ?? null, $typeChange ? $validated['type'] : null);
        }

        return redirect()->route('salaires.show', $professeur)
            ->with('notification', ['type' => 'success', 'message' => 'Salaire mis à jour']);
    }

    public function showStaff(User $user)
    {
        if (!$this->canAccessStaffUser($user)) {
            abort(403, "Vous n'avez pas accès à la gestion du salaire de ce membre du personnel.");
        }

        return view('comptabilite.salaires.staff-show', [
            'staffUser' => $user,
            'historique' => $user->historiqueSalaires()->with('modifiePar')->get(),
            'canEditSalaire' => Auth::user()->isComptable(),
            'detailFiscal' => $this->taxeSalaireService->calculerPour($user),
        ]);
    }

    public function updateStaff(Request $request, User $user)
    {
        if (!Auth::user()->isComptable() || !$this->canAccessStaffUser($user)) {
            abort(403, "Vous n'avez pas accès à la gestion du salaire de ce membre du personnel.");
        }

        $validated = $request->validate([
            'montant_salaire' => 'nullable|numeric|min:0',
            'personnes_a_charge' => 'nullable|integer|min:0|max:20',
        ]);

        $montantChange = (float) ($validated['montant_salaire'] ?? 0) !== (float) ($user->montant_salaire ?? 0);

        if ($montantChange) {
            HistoriqueSalaire::create([
                'user_id' => $user->id,
                'ancien_montant' => $user->montant_salaire,
                'nouveau_montant' => $validated['montant_salaire'] ?? null,
                'modifie_par_id' => Auth::id(),
            ]);
        }

        $ancienMontant = $user->montant_salaire;

        $user->update(array_merge($validated, [
            'personnes_a_charge' => (int) ($validated['personnes_a_charge'] ?? 0),
            'marie' => $request->boolean('marie'),
        ]));

        if ($montantChange) {
            app(SalaireNotifier::class)->remunerationModifiee($user, $ancienMontant, $validated['montant_salaire'] ?? null);
        }

        return redirect()->route('salaires.staff.show', $user)
            ->with('notification', ['type' => 'success', 'message' => 'Salaire mis à jour']);
    }
}
