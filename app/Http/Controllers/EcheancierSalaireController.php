<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\SalaireNotifier;
use App\Models\Cycle;
use App\Models\HistoriqueSalaire;
use App\Models\PaiementSalaire;
use App\Models\Professeur;
use App\Models\User;
use App\Services\BulletinSalairePdfService;
use App\Services\PointageService;
use App\Services\SalaireService;
use App\Services\TaxeSalaireService;
use App\Support\RolePermissions;
use App\Traits\FiltersByCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class EcheancierSalaireController extends Controller
{
    use FiltersByCycle;

    public function __construct(private SalaireService $salaireService)
    {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $moisCourant = now()->startOfMonth();

        $cycle = $this->resolveRequestedCycle($request);

        $professeurs = Professeur::with('cours.horaires')
            ->when($cycle, fn ($q) => $q->forCycle($cycle->id))
            ->get();

        $staff = User::role(RolePermissions::staffRoleNames())
            ->get()
            ->filter(fn ($u) => $this->canAccessStaffUser($u));

        if ($cycle) {
            $staff = $staff->filter(fn ($u) => in_array($cycle->id, $u->getAccessibleCycleIds()));
        }

        $paiementsDuMois = PaiementSalaire::where('mois', $moisCourant->toDateString())->get();
        $paiementsParProfesseur = $paiementsDuMois->whereNotNull('professeur_id')->groupBy('professeur_id');
        $paiementsParUser = $paiementsDuMois->whereNotNull('user_id')->groupBy('user_id');

        $historiqueParProfesseur = HistoriqueSalaire::whereIn('professeur_id', $professeurs->pluck('id'))
            ->orderBy('created_at')
            ->get()
            ->groupBy('professeur_id');
        $historiqueParUser = HistoriqueSalaire::whereIn('user_id', $staff->pluck('id'))
            ->orderBy('created_at')
            ->get()
            ->groupBy('user_id');

        $lignesProfesseurs = $professeurs->map(function ($p) use ($paiementsParProfesseur, $historiqueParProfesseur, $moisCourant) {
            $prevu = $this->salaireService->montantPrevuPourMois($p, $historiqueParProfesseur->get($p->id, collect()), $moisCourant);
            $resume = $this->salaireService->resumeMois($paiementsParProfesseur->get($p->id, collect()), $prevu);

            return array_merge([
                'label' => trim($p->nom . ' ' . $p->prenom),
                'type' => $p->type === Professeur::TYPE_VACATAIRE ? 'Vacataire' : 'Permanent',
                'route' => route('echeancier.show', $p),
            ], $resume);
        });

        $lignesStaff = $staff->map(function ($u) use ($paiementsParUser, $historiqueParUser, $moisCourant) {
            $prevu = $this->salaireService->montantPrevuPourMois($u, $historiqueParUser->get($u->id, collect()), $moisCourant);
            $resume = $this->salaireService->resumeMois($paiementsParUser->get($u->id, collect()), $prevu);

            return array_merge([
                'label' => trim($u->nom . ' ' . $u->prenom),
                'type' => $u->roleLabelAccorde(),
                'route' => route('echeancier.staff.show', $u),
            ], $resume);
        });

        $showCycleFilter = $user->hasRole('directeur_general')
            || $user->hasRole('comptable_general');

        return view('comptabilite.echeancier.index', [
            'mois' => $moisCourant,
            'lignesEnseignants' => $lignesProfesseurs->values(),
            'lignesPersonnel' => $lignesStaff->values(),
            'cycles' => $showCycleFilter ? Cycle::orderBy('ordre')->get() : collect(),
            'selectedCycleId' => $cycle?->id,
            'showCycleFilter' => $showCycleFilter,
        ]);
    }

    public function show(Request $request, Professeur $professeur)
    {
        if (!$this->canAccessProfesseur($professeur)) {
            abort(403, "Vous n'avez pas accès à l'échéancier de ce professeur.");
        }

        return view('comptabilite.echeancier.show', $this->donneesEcheancier($request, $professeur, 'professeur') + [
            'professeur' => $professeur,
            'label' => trim($professeur->nom . ' ' . $professeur->prenom),
            'typeLabel' => 'Enseignant',
        ]);
    }

    public function showStaff(Request $request, User $user)
    {
        if (!$this->canAccessStaffUser($user)) {
            abort(403, "Vous n'avez pas accès à l'échéancier de ce membre du personnel.");
        }

        return view('comptabilite.echeancier.staff-show', $this->donneesEcheancier($request, $user, 'staff') + [
            'staffUser' => $user,
            'label' => trim($user->nom . ' ' . $user->prenom),
            'typeLabel' => $user->roleLabelAccorde(),
        ]);
    }

    public function bulletin(Professeur $professeur, string $mois, BulletinSalairePdfService $pdf)
    {
        if (!$this->canAccessProfesseur($professeur)) {
            abort(403, "Vous n'avez pas accès au bulletin de salaire de ce professeur.");
        }

        return $this->genererBulletin($pdf, $professeur, 'professeur_id', $mois, trim($professeur->nom . ' ' . $professeur->prenom), 'Enseignant');
    }

    public function bulletinStaff(User $user, string $mois, BulletinSalairePdfService $pdf)
    {
        if (!$this->canAccessStaffUser($user)) {
            abort(403, "Vous n'avez pas accès au bulletin de salaire de ce membre du personnel.");
        }

        return $this->genererBulletin($pdf, $user, 'user_id', $mois, trim($user->nom . ' ' . $user->prenom), $user->roleLabelAccorde());
    }

    private function genererBulletin(BulletinSalairePdfService $pdf, Professeur|User $payee, string $payeeColonne, string $mois, string $label, string $typeLabel)
    {
        try {
            $moisDate = Carbon::createFromFormat('Y-m', $mois)->startOfMonth();
        } catch (\Exception) {
            abort(404);
        }

        $paiements = PaiementSalaire::where($payeeColonne, $payee->id)
            ->where('mois', $moisDate->toDateString())
            ->orderBy('date_paiement')
            ->get();

        $resume = $this->salaireService->resumeMois($paiements, $this->salaireService->montantPrevuActuel($payee));

        $data = [
            'label' => $label,
            'typeLabel' => $typeLabel,
            'mois' => $moisDate,
            'paiements' => $paiements,
            'resume' => $resume,
            'imprimePar' => Auth::user(),
        ];

        if ($payee instanceof Professeur && $payee->type === Professeur::TYPE_VACATAIRE) {
            $pointageService = app(PointageService::class);
            $data['detailHeures'] = $pointageService->bilanMoisParCours($payee, $moisDate);
            $data['tauxHoraire'] = (float) ($payee->montant_salaire ?? 0);
        } else {
            $data['detailFiscal'] = app(TaxeSalaireService::class)->calculerPour($payee);
            $data['personnesACharge'] = (int) ($payee->personnes_a_charge ?? 0);
            $data['marie'] = (bool) ($payee->marie ?? false);
        }

        return $pdf->download($data);
    }

    public function store(Request $request, Professeur $professeur)
    {
        if (!Auth::user()->isComptable() || !$this->canAccessProfesseur($professeur)) {
            abort(403, "Vous n'avez pas accès à l'échéancier de ce professeur.");
        }

        if ($professeur->type === Professeur::TYPE_VACATAIRE) {
            $moisPaiement = Carbon::createFromFormat('Y-m', $request->input('mois', now()->format('Y-m')))->startOfMonth();
            if (!$professeur->aDesPointagesValidesPourMois($moisPaiement)) {
                return redirect()->route('echeancier.show', [$professeur, 'annee' => $moisPaiement->year])
                    ->with('notification', [
                        'type' => 'danger',
                        'message' => 'Aucune heure pointée et validée pour ce mois. Veuillez saisir et valider le pointage avant d\'enregistrer un paiement.',
                    ]);
            }
            if ($professeur->aDesPointagesEnAttentePourMois($moisPaiement)) {
                return redirect()->route('echeancier.show', [$professeur, 'annee' => $moisPaiement->year])
                    ->with('notification', [
                        'type' => 'danger',
                        'message' => 'Des pointages sont en attente de validation pour ce mois. Veuillez les valider avant d\'enregistrer un paiement.',
                    ]);
            }
        }

        return $this->enregistrerPaiement($request, ['professeur_id' => $professeur->id], $this->salaireService->montantPrevuActuel($professeur), 'echeancier.show', $professeur);
    }

    public function storeStaff(Request $request, User $user)
    {
        if (!Auth::user()->isComptable() || !$this->canAccessStaffUser($user)) {
            abort(403, "Vous n'avez pas accès à l'échéancier de ce membre du personnel.");
        }

        return $this->enregistrerPaiement($request, ['user_id' => $user->id], $this->salaireService->montantPrevuActuel($user), 'echeancier.staff.show', $user);
    }

    public function destroy(PaiementSalaire $paiement)
    {
        $payee = $paiement->professeur_id ? $paiement->professeur : $paiement->user;
        $peutAcceder = $paiement->professeur_id
            ? $this->canAccessProfesseur($payee)
            : $this->canAccessStaffUser($payee);

        if (!Auth::user()->isComptable() || !$peutAcceder) {
            abort(403, "Vous n'avez pas accès à ce paiement.");
        }

        $paiement->update(['supprime_par_id' => Auth::id()]);
        $paiement->delete();

        app(SalaireNotifier::class)->paiementAnnule($paiement);

        $route = $paiement->professeur_id ? 'echeancier.show' : 'echeancier.staff.show';

        return redirect()->route($route, [$payee, 'annee' => Carbon::parse($paiement->mois)->year])
            ->with('notification', ['type' => 'success', 'message' => 'Paiement supprimé (conservé dans l\'historique).']);
    }

    /**
     * Enregistre un paiement (acompte ou solde) pour un employe sur un mois donne. Le
     * montant_prevu est historise au moment de la saisie : il reflete le taux en vigueur
     * maintenant, pas celui qui pourra s'appliquer apres une future revalorisation.
     */
    private function enregistrerPaiement(Request $request, array $payeeAttributes, float $montantPrevuActuel, string $routeName, $payee)
    {
        $validated = $request->validate([
            'mois' => 'required|date_format:Y-m',
            'montant' => 'required|numeric|min:0.01',
            'date_paiement' => 'required|date',
            'commentaire' => 'nullable|string|max:1000',
        ]);

        $mois = Carbon::createFromFormat('Y-m', $validated['mois'])->startOfMonth();
        if ($mois->greaterThan(now()->startOfMonth())) {
            abort(422, 'Impossible d\'enregistrer un paiement pour un mois futur.');
        }

        $montant = (float) $validated['montant'];
        $paiementsActifs = PaiementSalaire::where($payeeAttributes)->where('mois', $mois->toDateString())->get();
        $resume = $this->salaireService->resumeMois($paiementsActifs, $montantPrevuActuel);

        if ($resume['reste'] <= 0 || $montant > $resume['reste']) {
            return redirect()->route($routeName, [$payee, 'annee' => $mois->year])
                ->with('notification', [
                    'type' => 'danger',
                    'message' => $resume['reste'] <= 0
                        ? "Ce mois est déjà soldé, aucun paiement supplémentaire n'est possible."
                        : "Le montant dépasse le reste à payer pour ce mois (" . number_format($resume['reste'], 0, ',', ' ') . ' FCFA).',
                ]);
        }

        $paiementSalaire = PaiementSalaire::create($payeeAttributes + [
            'mois' => $mois->toDateString(),
            'montant' => $montant,
            'montant_prevu' => $montantPrevuActuel,
            'date_paiement' => $validated['date_paiement'],
            'commentaire' => $validated['commentaire'] ?? null,
        ]);

        $nouveauTotal = $resume['total_paye'] + $montant;
        $message = $nouveauTotal >= $resume['montant_prevu'] && $resume['montant_prevu'] > 0
            ? 'Paiement enregistré, mois soldé.'
            : 'Acompte enregistré.';

        app(SalaireNotifier::class)->paiement($paiementSalaire, $nouveauTotal >= $resume['montant_prevu'] && $resume['montant_prevu'] > 0);

        return redirect()->route($routeName, [$payee, 'annee' => $mois->year])
            ->with('notification', ['type' => 'success', 'message' => $message]);
    }

    /**
     * Construit les donnees de l'echeancier (par annee calendaire, mois par mois) pour un
     * professeur ou un membre du personnel.
     */
    private function donneesEcheancier(Request $request, $payee, string $typeCle): array
    {
        $payeeColonne = $typeCle === 'professeur' ? 'professeur_id' : 'user_id';

        $toutesAnnees = collect(PaiementSalaire::where($payeeColonne, $payee->id)->withTrashed()->get())
            ->map(fn ($p) => Carbon::parse($p->mois)->year)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        $annee = (int) ($request->integer('annee') ?: now()->year);
        if (!$toutesAnnees->contains($annee)) {
            $annee = now()->year;
        }

        $dernierMois = $annee === now()->year ? now()->month : 12;
        $historique = HistoriqueSalaire::where($payeeColonne, $payee->id)->orderBy('created_at')->get();

        $moisListe = collect(range($dernierMois, 1))->map(function ($m) use ($annee, $payeeColonne, $payee, $historique) {
            $moisDate = Carbon::create($annee, $m, 1);

            $paiements = PaiementSalaire::where($payeeColonne, $payee->id)
                ->where('mois', $moisDate->toDateString())
                ->orderBy('date_paiement')
                ->get();

            $paiementsSupprimes = PaiementSalaire::onlyTrashed()
                ->where($payeeColonne, $payee->id)
                ->where('mois', $moisDate->toDateString())
                ->with('supprimePar')
                ->orderBy('deleted_at')
                ->get();

            $prevu = $this->salaireService->montantPrevuPourMois($payee, $historique, $moisDate);

            $estVacataire = $payee instanceof Professeur && $payee->type === Professeur::TYPE_VACATAIRE;

            $baseCalcul = ($estVacataire && $payee->aDesPointagesValidesPourMois($moisDate))
                ? 'pointage'
                : 'estimation';

            $pointagesEnAttente = $estVacataire && $payee->aDesPointagesEnAttentePourMois($moisDate);
            $aucunPointage = $estVacataire
                && !$payee->aDesPointagesValidesPourMois($moisDate)
                && !$pointagesEnAttente;

            return array_merge([
                'mois' => $moisDate,
                'paiements' => $paiements,
                'paiementsSupprimes' => $paiementsSupprimes,
                'base_calcul' => $baseCalcul,
                'pointages_en_attente' => $pointagesEnAttente,
                'aucun_pointage' => $aucunPointage,
            ], $this->salaireService->resumeMois($paiements, $prevu));
        });

        return [
            'mois' => $moisListe,
            'annees' => $toutesAnnees,
            'anneeSelectionnee' => $annee,
            'canEdit' => Auth::user()->isComptable(),
        ];
    }

}
