<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements_salaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professeur_id')->nullable()->constrained('professeurs')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->date('mois');
            $table->decimal('montant', 10, 2);
            $table->decimal('montant_prevu', 10, 2);
            $table->date('date_paiement');
            $table->text('commentaire')->nullable();
            $table->foreignId('supprime_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['professeur_id', 'mois']);
            $table->index(['user_id', 'mois']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_salaires');
    }
};
