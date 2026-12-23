<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mode tutoriel : une visite guidée animée se lance sur chaque page tant qu'il est actif.
     * Actif par défaut pour tous les comptes, existants comme nouveaux.
     * tutoriel_pages_vues : noms de route déjà guidés (la visite ne se relance pas).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('tutoriel_actif')->default(true);
            $table->json('tutoriel_pages_vues')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tutoriel_actif', 'tutoriel_pages_vues']);
        });
    }
};
