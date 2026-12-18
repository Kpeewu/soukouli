<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cours', function (Blueprint $table) {
            $table->decimal('heures_semaine', 5, 2)->default(0)->after('coefficient');
        });

        // Backfill : un cours deja configure a deja ses heures reparties dans
        // cours_horaires (ecrites par l'ancien formulaire par-jour). On les somme
        // pour ne perdre aucune donnee existante avant que ce champ ne devienne
        // la source de verite du volume hebdomadaire.
        DB::table('cours_horaires')
            ->select('cours_id', DB::raw('SUM(heures) as total'))
            ->groupBy('cours_id')
            ->get()
            ->each(function ($row) {
                DB::table('cours')->where('id', $row->cours_id)->update([
                    'heures_semaine' => $row->total,
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('cours', function (Blueprint $table) {
            $table->dropColumn('heures_semaine');
        });
    }
};
