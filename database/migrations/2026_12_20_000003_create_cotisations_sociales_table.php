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
        Schema::create('cotisations_sociales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regime_fiscal_id')->constrained('regimes_fiscaux')->onDelete('cascade');
            $table->string('nom');
            $table->decimal('taux_salarial', 5, 2)->default(0);
            $table->decimal('taux_patronal', 5, 2)->default(0);
            $table->decimal('plafond_mensuel', 12, 2)->nullable();
            $table->boolean('deductible_impot')->default(true);
            $table->integer('ordre')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cotisations_sociales');
    }
};
