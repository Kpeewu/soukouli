<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Date d'embauche et matricule du personnel, utilises par les attestations d'emploi.
 * Les enseignants sont geres via la table professeurs, le reste du personnel via users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('matricule', 50)->nullable()->unique()->after('civilite');
            $table->date('date_embauche')->nullable()->after('matricule');
        });

        Schema::table('professeurs', function (Blueprint $table) {
            $table->string('matricule', 50)->nullable()->unique()->after('sexe');
            $table->date('date_embauche')->nullable()->after('matricule');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['matricule']);
            $table->dropColumn(['matricule', 'date_embauche']);
        });

        Schema::table('professeurs', function (Blueprint $table) {
            $table->dropUnique(['matricule']);
            $table->dropColumn(['matricule', 'date_embauche']);
        });
    }
};
