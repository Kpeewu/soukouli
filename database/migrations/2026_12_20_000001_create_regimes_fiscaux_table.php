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
        Schema::create('regimes_fiscaux', function (Blueprint $table) {
            $table->id();
            $table->string('pays')->unique();
            $table->string('nom_impot');
            $table->string('nom_affichage');
            $table->decimal('taux_abattement_forfaitaire', 5, 2)->nullable();
            $table->decimal('plafond_abattement_forfaitaire', 12, 2)->nullable();
            $table->boolean('actif')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regimes_fiscaux');
    }
};
