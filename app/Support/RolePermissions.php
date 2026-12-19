<?php

namespace App\Support;

class RolePermissions
{
    public static function directeur(): array
    {
        return [
            'eleves.view', 'eleves.create', 'eleves.edit', 'eleves.delete',
            'professeurs.view', 'professeurs.create', 'professeurs.edit', 'professeurs.delete',
            'classes.view', 'classes.create', 'classes.edit', 'classes.delete',
            'notes.view', 'notes.create', 'notes.edit', 'notes.delete',
            'evaluations.view', 'evaluations.create', 'evaluations.edit', 'evaluations.delete',
            'paiements.view', 'paiements.create', 'paiements.edit', 'paiements.delete',
            'matieres.view', 'matieres.create', 'matieres.edit', 'matieres.delete',
            'examens.view',
            'inscriptions_examen.view', 'inscriptions_examen.create', 'inscriptions_examen.edit',
            'emploi_du_temps.view', 'emploi_du_temps.edit',
            'disponibilites.view', 'disponibilites.edit',
            'pointage.view',
        ];
    }

    public static function professeur(): array
    {
        return [
            'notes.view',
            'notes.create',
            'notes.edit',
            'evaluations.view',
            'evaluations.create',
            'evaluations.edit',
            'classes.view',
            'eleves.view',
            'emploi_du_temps.view',
        ];
    }

    public static function comptable(): array
    {
        return [
            'comptabilite.dashboard',
            'comptabilite.eleves',
            'comptabilite.rapports',
            'paiements.view',
            'paiements.create',
            'paiements.edit',
            'recus.view',
            'recus.create',
            'recus.annuler',
            'eleves.view',
            'salaires.view',
            'salaires.edit',
            'echeancier.view',
            'echeancier.edit',
            'pointage.view',
            'pointage.edit',
        ];
    }

    public static function secretaire(): array
    {
        return [
            'eleves.view',
            'eleves.create',
            'eleves.edit',
            'classes.view',
            'inscriptions_examen.view',
            'inscriptions_examen.create',
            'inscriptions_examen.edit',
            // Comptabilite : consultation + encaissement (generation de recus), pas d'annulation
            'comptabilite.dashboard',
            'comptabilite.eleves',
            'comptabilite.rapports',
            'paiements.view',
            'paiements.create',
            'recus.view',
            'recus.create',
            'salaires.view',
            'emploi_du_temps.view',
            'emploi_du_temps.edit',
            'disponibilites.view',
            'disponibilites.edit',
            'pointage.view',
            'pointage.edit',
        ];
    }

    /**
     * Surveillants : uniquement l'assiduite des eleves (absences, retards,
     * comportement) - aucun autre acces.
     */
    public static function surveillant(): array
    {
        return [
            'eleves.view',
            'classes.view',
            'assiduite.view',
            'assiduite.create',
            'assiduite.edit',
            'assiduite.delete',
        ];
    }

    /**
     * Liste des roles de personnel non-enseignant (toutes les familles, variante "general"
     * incluse) ayant un salaire mensuel géré dans la comptabilité (gestion des salaires et
     * échéancier des paiements). Les enseignants (role "professeur") ont leur propre
     * mécanisme de salaire (voir Professeur::type/montant_salaire) et les admins n'ont pas
     * de salaire géré ici (rôle système).
     */
    public static function staffRoleNames(): array
    {
        $familles = ['directeur', 'comptable', 'secretaire', 'surveillant'];
        $suffixes = ['general', 'maternelle', 'primaire', 'college', 'lycee'];

        $roles = [];
        foreach ($familles as $famille) {
            foreach ($suffixes as $suffixe) {
                $roles[] = "{$famille}_{$suffixe}";
            }
        }

        return $roles;
    }
}
