<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pointages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seance_id')
                ->constrained('seances_emploi_du_temps')
                ->cascadeOnDelete();
            $table->foreignId('professeur_id')
                ->constrained('professeurs')
                ->cascadeOnDelete();
            $table->date('date');
            $table->enum('statut', ['present', 'absent']);
            $table->unsignedSmallInteger('duree_minutes');
            $table->text('commentaire')->nullable();
            $table->foreignId('saisi_par_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('valide')->default(false);
            $table->foreignId('valide_par_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('valide_le')->nullable();
            $table->timestamps();

            $table->unique(['seance_id', 'date']);
            $table->index(['professeur_id', 'date']);
            $table->index(['professeur_id', 'valide', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pointages');
    }
};
