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
        Schema::table('professeurs', function (Blueprint $table) {
            $table->unsignedTinyInteger('personnes_a_charge')->default(0)->after('montant_salaire');
            $table->boolean('marie')->default(false)->after('personnes_a_charge');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('professeurs', function (Blueprint $table) {
            $table->dropColumn(['personnes_a_charge', 'marie']);
        });
    }
};
