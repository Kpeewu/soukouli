<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devoirs_maison', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cours_id')
                ->constrained('cours')
                ->cascadeOnDelete();
            $table->string('titre');
            $table->text('consignes');
            $table->date('date_limite');
            $table->string('fichier_path')->nullable();
            $table->string('fichier_nom')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['cours_id', 'date_limite']);
            $table->index('date_limite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoirs_maison');
    }
};
