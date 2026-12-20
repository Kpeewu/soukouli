<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registre des attestations d'emploi generees par le personnel. Le snapshot fige les
 * informations imprimees pour que la re-impression et la verification par QR code
 * restent fideles a l'attestation d'origine.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attestations_emploi', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->string('token', 64)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('professeur_id')->nullable()->constrained('professeurs')->nullOnDelete();
            $table->json('snapshot');
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attestations_emploi');
    }
};
