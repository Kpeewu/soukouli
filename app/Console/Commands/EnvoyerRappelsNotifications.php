<?php

namespace App\Console\Commands;

use App\Models\AnneeScolaire;
use App\Models\ConfigurationFrais;
use App\Models\Cycle;
use App\Models\DevoirMaison;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\PaiementSalaire;
use App\Models\Pointage;
use App\Models\Professeur;
use App\Models\SessionExamen;
use App\Models\TranchePaiement;
use App\Models\User;
use App\Services\AnneeScolaireGenerationService;
use App\Services\ComptabiliteService;
use App\Services\Notifications\Notifiers\AnneeNotifier;
use App\Services\Notifications\Notifiers\AssiduiteNotifier;
use App\Services\Notifications\Notifiers\DevoirNotifier;
use App\Services\Notifications\Notifiers\EvaluationNotifier;
use App\Services\Notifications\Notifiers\ExamenNotifier;
use App\Services\Notifications\Notifiers\FraisNotifier;
use App\Services\Notifications\Notifiers\SalaireNotifier;
use App\Services\SalaireService;
use App\Support\RolePermissions;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Rappels quotidiens du cycle de vie de l'application (catalogue des notifications, cas "cron").
 * Chaque rappel porte une clé d'unicité : relancer la commande le même jour ne crée pas de doublon.
 */
class EnvoyerRappelsNotifications extends Command
{
    protected $signature = 'notifications:rappels {--seulement= : Ne lancer qu\'un groupe (devoirs, evaluations, pointages, frais, salaires, annee, examens)}';

    protected $description = 'Envoie les rappels planifiés (devoirs, évaluations, pointages, frais, salaires, année scolaire, examens)';

    private ?AnneeScolaire $annee = null;

    public function handle(): int
    {
        $this->annee = AnneeScolaire::getAnneeScolaire();

        $groupes = [
            'devoirs' => 'rappelsDevoirs',
            'evaluations' => 'rappelsEvaluations',
            'pointages' => 'rappelsPointages',
            'frais' => 'rappelsFrais',
            'salaires' => 'rappelsSalaires',
            'annee' => 'rappelsAnnee',
            'examens' => 'rappelsExamens',
        ];

        if ($seulement = $this->option('seulement')) {
            $groupes = array_intersect_key($groupes, array_flip(explode(',', $seulement)));
        }

        $this->info('[' . now()->format('Y-m-d H:i') . '] Rappels de notifications');

        foreach ($groupes as $nom => $methode) {
            try {
                $total = $this->{$methode}();
                $this->line("  -> {$nom} : {$total} notification(s)");
            } catch (Throwable $e) {
                report($e);
                $this->error("  -> {$nom} : erreur ({$e->getMessage()})");
            }
        }

        return self::SUCCESS;
    }

    /** A5 / A6 : devoirs à rendre demain et aujourd'hui. */
    private function rappelsDevoirs(): int
    {
        $notifier = app(DevoirNotifier::class);
        $total = 0;

        foreach (['demain' => today()->addDay(), 'aujourdhui' => today()] as $quand => $date) {
            DevoirMaison::whereDate('date_limite', $date)
                ->whereHas('cours.classe.promotion', fn ($q) => $q->where('annee_scolaire_id', $this->annee?->id))
                ->with('cours.matiere')
                ->each(function (DevoirMaison $devoir) use ($notifier, $quand, &$total) {
                    $total += $notifier->rappel($devoir, $quand);
                });
        }

        return $total;
    }

    /** B5 : évaluations dans 2 jours. B6 : notes non saisies à J+7 (professeur) puis J+14 (secrétaire). */
    private function rappelsEvaluations(): int
    {
        $notifier = app(EvaluationNotifier::class);
        $total = 0;
        $anneeId = $this->annee?->id;

        Evaluation::whereDate('date', today()->addDays(2))
            ->whereHas('cours.classe.promotion', fn ($q) => $q->where('annee_scolaire_id', $anneeId))
            ->each(function (Evaluation $evaluation) use ($notifier, &$total) {
                $total += $notifier->rappelEvaluation($evaluation);
            });

        // Devoirs et compositions dont aucune note n'a encore été saisie (toutes à 0)
        $nonSaisies = fn () => Evaluation::whereIn('type', ['devoir', 'composition'])
            ->whereHas('cours', fn ($q) => $q->whereNotNull('professeur_id'))
            ->whereHas('cours.classe.promotion', fn ($q) => $q->where('annee_scolaire_id', $anneeId))
            ->whereHas('notes')
            ->whereDoesntHave('notes', fn ($q) => $q->where('valeur', '>', 0));

        $nonSaisies()->whereDate('date', '<=', today()->subDays(7))
            ->each(function (Evaluation $evaluation) use ($notifier, &$total) {
                $total += $notifier->rappelNotesNonSaisies($evaluation, 'professeur');
            });

        $nonSaisies()->whereDate('date', '<=', today()->subDays(14))
            ->each(function (Evaluation $evaluation) use ($notifier, &$total) {
                $total += $notifier->rappelNotesNonSaisies($evaluation, 'secretaire');
            });

        return $total;
    }

    /** C7 : pointages non validés, à partir de 3 jours avant la fin du mois. */
    private function rappelsPointages(): int
    {
        if (today()->lt(today()->endOfMonth()->subDays(3)->startOfDay())) {
            return 0;
        }

        $notifier = app(AssiduiteNotifier::class);
        $mois = today()->startOfMonth();
        $total = 0;

        Pointage::pourMois($mois)->where('valide', false)
            ->selectRaw('professeur_id, count(*) as nombre')
            ->groupBy('professeur_id')
            ->get()
            ->each(function ($ligne) use ($notifier, $mois, &$total) {
                if ($professeur = Professeur::find($ligne->professeur_id)) {
                    $total += $notifier->rappelPointagesNonValides($professeur, (int) $ligne->nombre, $mois);
                }
            });

        return $total;
    }

    /** D4 : échéances à J-7 / J-1. D5 : retards. D6 : récapitulatif du lundi. */
    private function rappelsFrais(): int
    {
        if (!$this->annee) {
            return 0;
        }

        $notifier = app(FraisNotifier::class);
        $total = 0;

        $tranches = TranchePaiement::with('configurationFrais')
            ->whereHas('configurationFrais', fn ($q) => $q->where('annee_scolaire_id', $this->annee->id)->where('actif', true))
            ->where(function ($q) {
                $q->whereDate('date_limite', today()->addDays(7))
                    ->orWhereDate('date_limite', today()->addDay())
                    ->orWhereDate('date_limite', '<', today());
            })
            ->get();

        foreach ($tranches as $tranche) {
            $jours = (int) today()->diffInDays($tranche->date_limite, false);

            foreach ($this->elevesConcernesParFrais($tranche->configurationFrais) as $eleve) {
                $reste = (float) $tranche->montant - $tranche->getMontantPayeParEleve($eleve->id);
                if ($reste <= 0) {
                    continue;
                }

                $total += $jours > 0
                    ? $notifier->rappelEcheance($tranche, $eleve, $reste, $jours)
                    : $notifier->retard($tranche, $eleve, $reste);
            }
        }

        if (today()->isMonday()) {
            $comptabilite = app(ComptabiliteService::class);

            foreach (Cycle::all() as $cycle) {
                $retards = $comptabilite->getElevesEnRetard($cycle, $this->annee);
                $total += $notifier->recapRetards($cycle, $retards->count(), (float) $retards->sum('solde'));
            }

            $retards = $comptabilite->getElevesEnRetard(null, $this->annee);
            $total += $notifier->recapRetards(null, $retards->count(), (float) $retards->sum('solde'));
        }

        return $total;
    }

    /** E5 : salaires du mois précédent sans aucun paiement, à partir du 5 du mois. */
    private function rappelsSalaires(): int
    {
        if (today()->day < 5) {
            return 0;
        }

        $salaires = app(SalaireService::class);
        $mois = today()->subMonthNoOverflow()->startOfMonth();
        $payes = PaiementSalaire::where('mois', $mois->toDateString())->get();
        $profsPayes = $payes->pluck('professeur_id')->filter()->unique();
        $staffPayes = $payes->pluck('user_id')->filter()->unique();

        $professeurs = Professeur::whereNotIn('id', $profsPayes)->get()->filter(function (Professeur $p) use ($salaires, $mois) {
            return $p->type === Professeur::TYPE_VACATAIRE
                ? $p->aDesPointagesValidesPourMois($mois)
                : $salaires->montantPrevuActuel($p) > 0;
        });

        $staff = User::whereHas('roles', fn ($q) => $q->whereIn('name', RolePermissions::staffRoleNames()))
            ->whereNotIn('id', $staffPayes)
            ->get()
            ->filter(fn (User $u) => $salaires->montantPrevuActuel($u) > 0);

        return app(SalaireNotifier::class)->rappelSalairesImpayes($professeurs->count() + $staff->count(), $mois);
    }

    /** G3 : année suivante générée mais pas activée alors que la rentrée est passée (le lundi). */
    private function rappelsAnnee(): int
    {
        if (!today()->isMonday()) {
            return 0;
        }

        $label = app(AnneeScolaireGenerationService::class)->calculerLabelAnneeSuivante();
        $suivante = AnneeScolaire::where('annee', $label)->where('courant', false)->first();

        if (!$suivante || !preg_match('/^(\d{4})-/', $label, $m)) {
            return 0;
        }

        $rentree = Carbon::create((int) $m[1], 9, 1)->startOfDay();

        return today()->gte($rentree) ? app(AnneeNotifier::class)->rappelActivation($suivante) : 0;
    }

    /** H3 : examens dans 7 jours. */
    private function rappelsExamens(): int
    {
        $notifier = app(ExamenNotifier::class);
        $total = 0;

        SessionExamen::whereDate('date_debut', today()->addDays(7))
            ->where('statut', 'programme')
            ->each(function (SessionExamen $session) use ($notifier, &$total) {
                $total += $notifier->rappelExamen($session);
            });

        return $total;
    }

    /**
     * Élèves soumis à une configuration de frais : inscrits cette année dans le cycle,
     * au niveau de la configuration s'il est précisé.
     */
    private function elevesConcernesParFrais(?ConfigurationFrais $config)
    {
        if (!$config) {
            return collect();
        }

        return Eleve::whereNotNull('user_id')
            ->whereHas('classes.promotion', function ($q) use ($config) {
                $q->where('annee_scolaire_id', $config->annee_scolaire_id)
                    ->where('cycle_id', $config->cycle_id);
                if ($config->niveau) {
                    $q->where('nom', $config->niveau);
                }
            })
            ->get();
    }
}
