<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seances_emploi_du_temps', function (Blueprint $table) {
            $table->dropForeign(['cours_id']);
        });

        Schema::table('seances_emploi_du_temps', function (Blueprint $table) {
            $table->unsignedBigInteger('cours_id')->nullable()->change();
            $table->foreign('cours_id')->references('id')->on('cours')->onDelete('cascade');

            $table->foreignId('classe_id')->nullable()->after('cours_id')->constrained('classes')->onDelete('cascade');
            $table->string('libelle_devoir', 255)->nullable()->after('origine');
        });
    }

    public function down(): void
    {
        Schema::table('seances_emploi_du_temps', function (Blueprint $table) {
            $table->dropForeign(['classe_id']);
            $table->dropColumn(['classe_id', 'libelle_devoir']);

            $table->dropForeign(['cours_id']);
        });

        Schema::table('seances_emploi_du_temps', function (Blueprint $table) {
            $table->unsignedBigInteger('cours_id')->nullable(false)->change();
            $table->foreign('cours_id')->references('id')->on('cours')->onDelete('cascade');
        });
    }
};
