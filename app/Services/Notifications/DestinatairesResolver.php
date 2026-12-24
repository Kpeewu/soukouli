<?php

namespace App\Services\Notifications;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Cours;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Professeur;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Traduit une cible métier (une classe, un cours, un rôle sur un cycle…) en requête
 * sur les comptes utilisateurs à notifier. Seuls les élèves et professeurs ayant un
 * compte (user_id non nul) sont retenus.
 */
class DestinatairesResolver
{
    /**
     * Comptes des élèves inscrits dans la classe.
     */
    public function elevesDeClasse(Classe|int $classe): Builder
    {
        $classeId = $classe instanceof Classe ? $classe->id : $classe;

        return User::whereIn('id', Eleve::whereNotNull('user_id')
            ->whereHas('classes', fn ($q) => $q->where('classes.id', $classeId))
            ->select('user_id'));
    }

    /**
     * Comptes des élèves inscrits dans plusieurs classes.
     */
    public function elevesDeClasses(array $classeIds): Builder
    {
        return User::whereIn('id', Eleve::whereNotNull('user_id')
            ->whereHas('classes', fn ($q) => $q->whereIn('classes.id', $classeIds))
            ->select('user_id'));
    }

    /**
     * Comptes des élèves d'un cycle (optionnellement restreint à un niveau) pour une année scolaire.
     */
    public function elevesDuCycle(Cycle|int|null $cycle, ?AnneeScolaire $annee = null, ?string $niveau = null): Builder
    {
        $cycleId = $cycle instanceof Cycle ? $cycle->id : $cycle;
        $annee = $annee ?? AnneeScolaire::getAnneeScolaire();

        return User::whereIn('id', Eleve::whereNotNull('user_id')
            ->whereHas('classes.promotion', function ($q) use ($cycleId, $annee, $niveau) {
                if ($cycleId) {
                    $q->where('cycle_id', $cycleId);
                }
                if ($annee) {
                    $q->where('annee_scolaire_id', $annee->id);
                }
                if ($niveau) {
                    $q->where('nom', $niveau);
                }
            })
            ->select('user_id'));
    }

    /**
     * Compte de l'élève (requête vide s'il n'a pas de compte).
     */
    public function eleve(Eleve $eleve): Builder
    {
        return User::where('id', $eleve->user_id ?? 0);
    }

    /**
     * Comptes des parents (père, mère, tuteur) rattachés à l'élève.
     */
    public function parents(Eleve $eleve): Builder
    {
        return User::whereIn('id', DB::table('eleve_parent')->where('eleve_id', $eleve->id)->select('user_id'));
    }

    /**
     * Élèves de la classe ayant au moins un compte parent (même périmètre que elevesDeClasse).
     *
     * @return Collection<int, Eleve>
     */
    public function elevesAvecParentsDeClasse(Classe|int $classe): Collection
    {
        $classeId = $classe instanceof Classe ? $classe->id : $classe;

        return Eleve::whereHas('classes', fn ($q) => $q->where('classes.id', $classeId))
            ->whereHas('parents')
            ->get();
    }

    /**
     * Compte du professeur (requête vide s'il n'a pas de compte).
     */
    public function professeur(?Professeur $professeur): Builder
    {
        return User::where('id', $professeur?->user_id ?? 0);
    }

    /**
     * Compte du professeur titulaire du cours.
     */
    public function professeurDuCours(Cours $cours): Builder
    {
        return $this->professeur($cours->professeur);
    }

    /**
     * Comptes des professeurs intervenant dans une classe (cours + titulaire).
     */
    public function professeursDeClasse(Classe $classe): Builder
    {
        $professeurIds = Cours::where('classe_id', $classe->id)->whereNotNull('professeur_id')->pluck('professeur_id')
            ->push($classe->professeur_id)
            ->filter()
            ->unique();

        return User::whereIn('id', Professeur::whereIn('id', $professeurIds)->whereNotNull('user_id')->select('user_id'));
    }

    /**
     * Comptes des professeurs intervenant dans un cycle.
     */
    public function professeursDuCycle(Cycle|int $cycle): Builder
    {
        $cycleId = $cycle instanceof Cycle ? $cycle->id : $cycle;

        return User::whereIn('id', Professeur::forCycle($cycleId)->whereNotNull('user_id')->select('user_id'));
    }

    /**
     * Comptes ayant le rôle "{base}_general" et, si un cycle est donné, le rôle "{base}_{code du cycle}"
     * (même nommage que CycleRoleProvisioner). Ex: parRole('comptable', $cycle).
     */
    public function parRole(string|array $bases, Cycle|int|null $cycle = null): Builder
    {
        $cycle = is_int($cycle) ? Cycle::find($cycle) : $cycle;
        $noms = [];

        foreach ((array) $bases as $base) {
            $noms[] = "{$base}_general";
            if ($cycle) {
                $noms[] = $base . '_' . strtolower($cycle->code);
            }
        }

        return User::whereHas('roles', fn ($q) => $q->whereIn('name', $noms));
    }

    /**
     * Comptes ayant exactement l'un des rôles donnés.
     */
    public function roles(array $roles): Builder
    {
        return User::whereHas('roles', fn ($q) => $q->whereIn('name', $roles));
    }

    public function admins(): Builder
    {
        return $this->roles(['admin']);
    }

    /**
     * Cycle d'une classe (via sa promotion).
     */
    public function cycleDeClasse(?Classe $classe): ?Cycle
    {
        return $classe?->promotion?->cycle;
    }
}
