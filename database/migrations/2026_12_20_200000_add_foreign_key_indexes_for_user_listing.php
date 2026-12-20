<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL n'indexe pas automatiquement les colonnes de cle etrangere : les jointures et
 * sous-requetes eleve -> classe -> promotion -> cycle (liste des utilisateurs, sidebar,
 * scopes forCycle) parcouraient ces tables en entier.
 *
 * "if not exists" : la migration ne casse pas si un index equivalent a deja ete cree a la main.
 */
return new class extends Migration
{
    private const INDEXES = [
        'classe_eleve' => ['eleve_id', 'classe_id'],
        'classes' => ['promotion_id', 'professeur_id'],
        'cours' => ['classe_id', 'professeur_id', 'matiere_id'],
        'promotions' => ['cycle_id', 'annee_scolaire_id'],
        'eleves' => ['user_id'],
        'professeurs' => ['user_id', 'cycle_id'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement(sprintf(
                    'create index if not exists %s on %s (%s)',
                    "{$table}_{$column}_index",
                    $table,
                    $column
                ));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement(sprintf('drop index if exists %s', "{$table}_{$column}_index"));
            }
        }
    }
};
