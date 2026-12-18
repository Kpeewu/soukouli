<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\CoursHoraire;
use App\Models\SeanceEmploiDuTemps;
use Illuminate\Support\Facades\DB;

/**
 * Recalcule le cache cours_horaires (heures PLACEES, par cours et par jour) a
 * partir des SeanceEmploiDuTemps reellement en base. Doit etre appele apres toute
 * ecriture sur SeanceEmploiDuTemps : generation automatique, placement manuel,
 * suppression manuelle, "vider la classe".
 */
class CoursHoraireSyncService
{
    public function __construct(private GrilleHoraireService $grilleHoraireService)
    {
    }

    /**
     * @param iterable<int> $coursIds
     */
    public function synchroniserCoursIds(iterable $coursIds): void
    {
        $coursIds = collect($coursIds)->filter()->unique()->values();

        if ($coursIds->isEmpty()) {
            return;
        }

        // Somme en minutes, par cours_id puis par jour, de toutes les seances
        // (manuelles + auto confondues : le cache reflete l'emploi du temps reel,
        // peu importe l'origine du creneau).
        $sommesMinutes = [];

        SeanceEmploiDuTemps::whereIn('cours_id', $coursIds)->get()
            ->each(function (SeanceEmploiDuTemps $seance) use (&$sommesMinutes) {
                $debut = $this->grilleHoraireService->versMinutes($seance->heure_debut);
                $fin = $this->grilleHoraireService->versMinutes($seance->heure_fin);

                $sommesMinutes[$seance->cours_id][$seance->jour] =
                    ($sommesMinutes[$seance->cours_id][$seance->jour] ?? 0) + ($fin - $debut);
            });

        DB::transaction(function () use ($coursIds, $sommesMinutes) {
            foreach ($coursIds as $coursId) {
                foreach (CoursHoraire::JOURS as $jour) {
                    $minutes = $sommesMinutes[$coursId][$jour] ?? 0;

                    CoursHoraire::updateOrCreate(
                        ['cours_id' => $coursId, 'jour' => $jour],
                        ['heures' => round($minutes / 60, 2)]
                    );
                }
            }
        });
    }

    public function synchroniserClasse(Classe $classe): void
    {
        $this->synchroniserCoursIds($classe->cours()->pluck('id'));
    }
}
