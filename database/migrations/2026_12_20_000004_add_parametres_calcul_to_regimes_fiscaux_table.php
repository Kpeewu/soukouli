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
        Schema::table('regimes_fiscaux', function (Blueprint $table) {
            $table->string('periodicite_bareme')->default('mensuel')->after('nom_affichage');
            $table->boolean('abattement_apres_cotisations')->default(false)->after('plafond_abattement_forfaitaire');
            $table->unsignedInteger('arrondi_base_imposable')->nullable()->after('abattement_apres_cotisations');
            $table->unsignedInteger('arrondi_impot_pas')->default(1)->after('arrondi_base_imposable');
            $table->string('arrondi_impot_mode')->default('plus_proche')->after('arrondi_impot_pas');
            $table->decimal('reduction_impot_taux_revenu', 5, 2)->nullable()->after('arrondi_impot_mode');
            $table->decimal('deduction_par_personne_a_charge', 12, 2)->nullable()->after('reduction_impot_taux_revenu');
            $table->unsignedTinyInteger('max_personnes_a_charge')->nullable()->after('deduction_par_personne_a_charge');
            $table->decimal('reduction_impot_taux_marie', 5, 2)->nullable()->after('max_personnes_a_charge');
            $table->json('reductions_charges_famille')->nullable()->after('reduction_impot_taux_marie');
            $table->boolean('conjoint_a_charge')->default(false)->after('reductions_charges_famille');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('regimes_fiscaux', function (Blueprint $table) {
            $table->dropColumn([
                'periodicite_bareme',
                'abattement_apres_cotisations',
                'arrondi_base_imposable',
                'arrondi_impot_pas',
                'arrondi_impot_mode',
                'reduction_impot_taux_revenu',
                'deduction_par_personne_a_charge',
                'max_personnes_a_charge',
                'reduction_impot_taux_marie',
                'reductions_charges_famille',
                'conjoint_a_charge',
            ]);
        });
    }
};
