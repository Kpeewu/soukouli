<?php

namespace App\Support;

use App\Models\Cycle;
use App\Models\Professeur;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Source unique de verite pour determiner quel compte utilisateur un
 * directeur/secretaire (general ou de cycle) a le droit de creer, modifier,
 * supprimer ou simplement voir.
 */
class UserManagementAuthorizer
{
    private const RANK = [
        'directeur_general' => 10,
        'secretaire_general' => 9,
        'directeur_cycle' => 8,
        'secretaire_cycle' => 7,
        'comptable_general' => 6,
        'comptable_cycle' => 5,
        'surveillant_general' => 4,
        'surveillant_cycle' => 3,
    ];

    private const FAMILIES = ['directeur', 'secretaire', 'comptable', 'surveillant'];

    /** @var array<int, array{general: bool, cycle: ?Cycle}> */
    private static array $actorScopes = [];

    /** @var array<string, array<int>> ids de comptes eleves/enseignants par cycle (cache de la requete) */
    private static array $cycleUserIds = [];

    /**
     * Decompose un nom de role "{famille}_general" ou "{famille}_{code_cycle}"
     * en famille + portee ('general', un code de cycle, ou null si le role
     * n'appartient a aucune des familles geree ici, ex: admin, professeur).
     */
    private static function parseRoleName(?string $roleName): array
    {
        if (!$roleName) {
            return ['family' => null, 'scope' => null];
        }

        foreach (self::FAMILIES as $family) {
            if ($roleName === $family) {
                return ['family' => $family, 'scope' => null];
            }

            if (str_starts_with($roleName, $family . '_')) {
                $suffix = Str::after($roleName, $family . '_');
                return ['family' => $family, 'scope' => $suffix === 'general' ? 'general' : $suffix];
            }
        }

        return ['family' => null, 'scope' => null];
    }

    private static function rankKeyFor(string $family, string $scope): string
    {
        return $family . '_' . ($scope === 'general' ? 'general' : 'cycle');
    }

    /**
     * Un utilisateur peut-il, en principe, gerer des comptes (creation/edition/
     * suppression) ? Seuls admin, directeur_* et secretaire_* le peuvent.
     */
    public static function canManageAccounts(User $actor): bool
    {
        return $actor->isAdmin() || $actor->isDirecteur() || $actor->isSecretaire();
    }

    /**
     * L'acteur peut-il creer/affecter/conserver le role $targetRoleName sur
     * un compte ?
     */
    public static function canAssignRole(User $actor, ?string $targetRoleName): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if (!self::canManageAccounts($actor) || !$targetRoleName) {
            return false;
        }

        ['family' => $targetFamily, 'scope' => $targetScope] = self::parseRoleName($targetRoleName);

        // admin, professeur (ou tout role hors des 4 familles) : jamais assignable par un non-admin.
        if ($targetFamily === null) {
            return false;
        }

        // Exception: seul secretaire_general peut creer/modifier un compte directeur
        // (general ou de cycle), quel que soit le rang.
        if ($targetFamily === 'directeur') {
            return $actor->hasRole('secretaire_general');
        }

        $actorRole = $actor->roles->first(
            fn ($role) => in_array($role->name, ['directeur_general', 'secretaire_general'], true)
                || str_starts_with($role->name, 'directeur_')
                || str_starts_with($role->name, 'secretaire_')
        );

        if (!$actorRole) {
            return false;
        }

        ['family' => $actorFamily, 'scope' => $actorScope] = self::parseRoleName($actorRole->name);

        // Portee cycle: un acteur scope sur un cycle ne peut toucher que les
        // comptes de ce meme cycle, jamais un compte "_general".
        if ($targetScope === 'general') {
            if ($actorScope !== 'general') {
                return false;
            }
        } else {
            if ($actorScope !== 'general' && $actorScope !== $targetScope) {
                return false;
            }
        }

        // Rang strict: la cible doit etre strictement inferieure au rang de l'acteur.
        $actorRankKey = self::rankKeyFor($actorFamily, $actorScope ?? 'general');
        $targetRankKey = self::rankKeyFor($targetFamily, $targetScope ?? 'general');

        $actorRank = self::RANK[$actorRankKey] ?? null;
        $targetRank = self::RANK[$targetRankKey] ?? null;

        if ($actorRank === null || $targetRank === null) {
            return false;
        }

        return $targetRank < $actorRank;
    }

    /**
     * Filtre une liste de noms de roles (ex: tous les roles disponibles)
     * pour ne garder que ceux que l'acteur a le droit d'assigner.
     */
    public static function assignableRoleNames(User $actor, iterable $allRoleNames): array
    {
        $names = is_array($allRoleNames) ? $allRoleNames : iterator_to_array($allRoleNames);

        if ($actor->isAdmin()) {
            return $names;
        }

        return array_values(array_filter($names, fn ($name) => self::canAssignRole($actor, $name)));
    }

    /**
     * L'acteur peut-il voir, dans la liste des utilisateurs, un compte
     * possedant le role $roleName ?
     */
    public static function canSeeAccountWithRole(User $actor, ?string $roleName): bool
    {
        return self::canAssignRole($actor, $roleName);
    }

    /**
     * Un utilisateur peut-il consulter la liste des comptes ? Tout le personnel
     * (directeur, secretaire, comptable, surveillant) et l'admin.
     */
    public static function canViewAccounts(User $actor): bool
    {
        return $actor->isAdmin()
            || $actor->isDirecteur()
            || $actor->isSecretaire()
            || $actor->isComptable()
            || $actor->isSurveillant();
    }

    public static function isEleveRole(?string $roleName): bool
    {
        return $roleName === 'eleve';
    }

    public static function isProfesseurRole(?string $roleName): bool
    {
        return $roleName === 'professeur' || str_starts_with((string) $roleName, 'professeur_');
    }

    public static function isParentRole(?string $roleName): bool
    {
        return $roleName === 'parent';
    }

    /**
     * Rôles liés à une fiche (élève, parent, enseignant) : verrouillés dans la gestion des comptes,
     * gérés depuis l'inscription des élèves et la gestion des enseignants.
     */
    public static function isEleveOrProfesseurRole(?string $roleName): bool
    {
        return self::isEleveRole($roleName) || self::isParentRole($roleName) || self::isProfesseurRole($roleName);
    }

    /**
     * Portee de l'acteur pour la consultation des enseignants/eleves :
     * - ['general' => true,  'cycle' => null]  : tous les cycles
     * - ['general' => false, 'cycle' => Cycle] : un seul cycle
     * - ['general' => false, 'cycle' => null]  : aucun cycle resolu (ne voit rien)
     */
    private static function actorScope(User $actor): array
    {
        // Appelee pour chaque ligne de la liste : on ne resout le cycle qu'une fois par acteur
        return self::$actorScopes[$actor->id] ??= self::resolveActorScope($actor);
    }

    private static function resolveActorScope(User $actor): array
    {
        foreach (self::FAMILIES as $family) {
            if ($actor->hasRole($family . '_general')) {
                return ['general' => true, 'cycle' => null];
            }
        }

        $cycle = $actor->getManagedCycle()
            ?? $actor->getSecretaireCycle()
            ?? $actor->getComptableCycle()
            ?? $actor->getSurveillantCycle();

        return ['general' => false, 'cycle' => $cycle];
    }

    /**
     * Filtre la requete de la liste des utilisateurs selon ce que l'acteur a le droit de voir.
     */
    public static function scopeVisibleAccounts(Builder $query, User $actor): Builder
    {
        if ($actor->isAdmin()) {
            return $query;
        }

        $roleNames = \Spatie\Permission\Models\Role::pluck('name');
        $staffRoles = self::canManageAccounts($actor) ? self::assignableRoleNames($actor, $roleNames) : [];
        // Le surveillant ne voit que les comptes eleves
        $professeurRoles = ($actor->isDirecteur() || $actor->isSecretaire() || $actor->isComptable())
            ? $roleNames->filter(fn ($name) => self::isProfesseurRole($name))->values()->all()
            : [];

        ['general' => $general, 'cycle' => $cycle] = self::actorScope($actor);
        $cycleId = $cycle?->id;

        if (!$general && !$cycleId) {
            // Role de cycle dont le cycle est introuvable : seuls les comptes du personnel restent visibles
            $professeurRoles = [];
        }

        return $query->where(function (Builder $q) use ($staffRoles, $professeurRoles, $general, $cycleId) {
            $q->whereRaw('1 = 0');

            if (!empty($staffRoles)) {
                $q->orWhereHas('roles', fn ($r) => $r->whereIn('name', $staffRoles));
            }

            if (!empty($professeurRoles)) {
                $q->orWhere(function (Builder $p) use ($professeurRoles, $general, $cycleId) {
                    $p->whereHas('roles', fn ($r) => $r->whereIn('name', $professeurRoles));
                    if (!$general) {
                        $p->whereIn('users.id', self::professeurUserIdsForCycle($cycleId));
                    }
                });
            }

            if ($general || $cycleId) {
                $q->orWhere(function (Builder $e) use ($general, $cycleId) {
                    $e->whereHas('roles', fn ($r) => $r->where('name', 'eleve'));
                    if (!$general) {
                        $e->whereIn('users.id', self::eleveUserIdsForCycle($cycleId));
                    }
                });

                $q->orWhere(function (Builder $p) use ($general, $cycleId) {
                    $p->whereHas('roles', fn ($r) => $r->where('name', 'parent'));
                    if (!$general) {
                        $p->whereIn('users.id', self::parentUserIdsForCycle($cycleId));
                    }
                });
            }
        });
    }

    /**
     * Ids des comptes eleves dont la classe ACTUELLE (derniere ligne classe_eleve, comme
     * Eleve::getClasseActuelle()) est dans le cycle. Calcule en une seule requete puis passe
     * en whereIn : une sous-requete correlee par utilisateur etait tres lente (pas d'index
     * sur les cles etrangeres).
     *
     * @return array<int>
     */
    private static function eleveUserIdsForCycle(int $cycleId): array
    {
        return self::$cycleUserIds["eleve:$cycleId"] ??= collect(DB::select(
            'select e.user_id
               from (select distinct on (ce.eleve_id) ce.eleve_id, p.cycle_id
                       from classe_eleve ce
                       join classes c on c.id = ce.classe_id
                       join promotions p on p.id = c.promotion_id
                      order by ce.eleve_id, ce.id desc) actuelle
               join eleves e on e.id = actuelle.eleve_id
              where actuelle.cycle_id = ? and e.user_id is not null',
            [$cycleId]
        ))->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Ids des comptes parents ayant au moins un enfant dont la classe actuelle est dans le cycle.
     *
     * @return array<int>
     */
    private static function parentUserIdsForCycle(int $cycleId): array
    {
        return self::$cycleUserIds["parent:$cycleId"] ??= DB::table('eleve_parent')
            ->join('eleves', 'eleves.id', '=', 'eleve_parent.eleve_id')
            ->whereIn('eleves.user_id', self::eleveUserIdsForCycle($cycleId))
            ->distinct()
            ->pluck('eleve_parent.user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Ids des comptes enseignants intervenant dans le cycle (Professeur::scopeForCycle).
     *
     * @return array<int>
     */
    private static function professeurUserIdsForCycle(int $cycleId): array
    {
        return self::$cycleUserIds["professeur:$cycleId"] ??= Professeur::forCycle($cycleId)
            ->whereNotNull('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * La cible (compte eleve ou enseignant) est-elle dans la portee de l'acteur ?
     */
    private static function eleveOrProfesseurInScope(User $actor, User $target, string $roleName): bool
    {
        ['general' => $general, 'cycle' => $cycle] = self::actorScope($actor);

        if ($general) {
            return true;
        }
        if (!$cycle) {
            return false;
        }

        if (self::isEleveRole($roleName)) {
            return $target->eleve?->getCycleActuel()?->id === $cycle->id;
        }

        if (self::isParentRole($roleName)) {
            return $target->enfants->contains(fn ($enfant) => $enfant->getCycleActuel()?->id === $cycle->id);
        }

        return (bool) $target->professeur?->intervientDansCycle($cycle->id);
    }

    /**
     * Ids des comptes d'une liste DEJA filtree par scopeVisibleAccounts que l'acteur peut
     * modifier/supprimer, calcules sans requete par ligne. Les routes edit/update/destroy
     * gardent la verification exacte via la policy (canManageTarget).
     *
     * @param iterable<User> $visibleUsers
     * @return array<int, true>
     */
    public static function manageableIds(User $actor, iterable $visibleUsers): array
    {
        $canManageLinked = $actor->isAdmin() || $actor->isDirecteur() || $actor->isSecretaire();
        $byRole = [];
        $ids = [];

        foreach ($visibleUsers as $user) {
            $roleName = $user->roles->first()?->name;

            $allowed = $actor->isAdmin()
                || (self::isEleveOrProfesseurRole($roleName)
                    ? $canManageLinked
                    : ($byRole[$roleName ?? ''] ??= self::canAssignRole($actor, $roleName)));

            if ($allowed) {
                $ids[$user->id] = true;
            }
        }

        return $ids;
    }

    /**
     * L'acteur peut-il modifier/supprimer ce compte ?
     */
    public static function canManageTarget(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        $roleName = $target->roles->first()?->name;

        if (self::isEleveOrProfesseurRole($roleName)) {
            return ($actor->isDirecteur() || $actor->isSecretaire())
                && self::eleveOrProfesseurInScope($actor, $target, $roleName);
        }

        return self::canAssignRole($actor, $roleName);
    }

    /**
     * Libelle lisible d'un role : "Comptable — Lycée", "Directeur — Tous les cycles", "Élève"...
     *
     * @param Collection|null $cyclesByCode cycles indexes par code en minuscules (evite une requete par appel)
     */
    public static function roleLabel(?string $roleName, ?Collection $cyclesByCode = null): string
    {
        if (!$roleName) {
            return '';
        }
        if ($roleName === 'admin') {
            return 'Administrateur';
        }
        if (self::isEleveRole($roleName)) {
            return 'Élève';
        }
        if (self::isParentRole($roleName)) {
            return 'Parent';
        }
        if (self::isProfesseurRole($roleName)) {
            return 'Enseignant';
        }

        $familyLabels = [
            'directeur' => 'Directeur',
            'secretaire' => 'Secrétaire',
            'comptable' => 'Comptable',
            'surveillant' => 'Surveillant',
        ];

        ['family' => $family, 'scope' => $scope] = self::parseRoleName($roleName);

        if ($family === null) {
            return Str::ucfirst(str_replace('_', ' ', $roleName));
        }

        $label = $familyLabels[$family];

        if ($scope === null) {
            return $label;
        }
        if ($scope === 'general') {
            return $label . ' — Tous les cycles';
        }

        $cyclesByCode ??= Cycle::all()->keyBy(fn ($c) => strtolower($c->code));
        $cycle = $cyclesByCode->get(strtolower($scope));

        return $label . ' — ' . ($cycle?->nom ?? Str::upper($scope));
    }
}
