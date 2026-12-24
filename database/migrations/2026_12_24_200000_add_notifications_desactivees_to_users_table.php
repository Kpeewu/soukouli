<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Préférences de notification : codes des types que l'utilisateur a désactivés.
     * Logique opt-out : null ou liste vide = tout est reçu, et un nouveau type est actif par défaut.
     * jsonb pour filtrer à l'envoi avec l'opérateur @> (whereJsonContains).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->jsonb('notifications_desactivees')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notifications_desactivees');
        });
    }
};
