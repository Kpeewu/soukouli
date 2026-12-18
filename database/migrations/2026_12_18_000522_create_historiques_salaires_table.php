<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historiques_salaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professeur_id')->nullable()->constrained('professeurs')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('ancien_type')->nullable();
            $table->string('nouveau_type')->nullable();
            $table->decimal('ancien_montant', 10, 2)->nullable();
            $table->decimal('nouveau_montant', 10, 2)->nullable();
            $table->foreignId('modifie_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('professeur_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historiques_salaires');
    }
};
