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
        Schema::create('tranches_impot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regime_fiscal_id')->constrained('regimes_fiscaux')->onDelete('cascade');
            $table->integer('numero');
            $table->decimal('seuil_min', 12, 2);
            $table->decimal('seuil_max', 12, 2)->nullable();
            $table->decimal('taux', 5, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tranches_impot');
    }
};
