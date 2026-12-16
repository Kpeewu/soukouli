<?php

namespace App\Support;

use App\Models\User;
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
}
