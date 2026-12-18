<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pauses_grille_horaire', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grille_horaire_niveau_id')->constrained('grilles_horaires_niveaux')->onDelete('cascade');
            $table->string('nom')->nullable();
            $table->time('heure_debut');
            $table->unsignedSmallInteger('duree_minutes');
            $table->timestamps();
            $table->index('grille_horaire_niveau_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pauses_grille_horaire');
    }
};
