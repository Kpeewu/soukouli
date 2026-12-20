<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\DisponibiliteProfesseur;
use App\Models\SeanceEmploiDuTemps;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Lecture de l'emploi du temps d'une classe : séances, grille et prochaine séance.
 */
class EmploiDuTempsLectureService
{
    public function __construct(private GrilleHoraireService $grilleHoraireService)
    {
    }

    /**
     * Séances de cours de la classe + créneaux de devoir.
     */
    public function seancesClasse(Classe $classe): Collection
    {
        $classe->loadMissing('cours.matiere', 'cours.professeur', 'cours.seances');

        $seancesCours = $classe->cours->flatMap(function ($cours) {
            return $cours->seances->each(fn ($seance) => $seance->setRelation('cours', $cours));
        });
        $seancesDevoirs = SeanceEmploiDuTemps::where('classe_id', $classe->id)
            ->whereNull('cours_id')
            ->get();

        return $seancesCours->merge($seancesDevoirs)->values();
    }

    /**
     * Grille [runIndex][slotIndex][jour] => seance|null, calculée en minutes
     * (et non par comparaison de chaînes "H:i" / "H:i:s").
     */
    public function construireGrille(array $runs, Collection $seances): array
    {
        $grid = [];
        foreach ($runs as $runIndex => $run) {
            foreach ($run as $slotIndex => $slot) {
                $debutMin = $this->grilleHoraireService->versMinutes($slot['heure_debut']);
                $finMin = $this->grilleHoraireService->versMinutes($slot['heure_fin']);

                foreach (DisponibiliteProfesseur::JOURS as $jour) {
                    $grid[$runIndex][$slotIndex][$jour] = $seances->first(function ($seance) use ($jour, $debutMin, $finMin) {
                        if ($seance->jour !== $jour) {
                            return false;
                        }

                        $seanceDebut = $this->grilleHoraireService->versMinutes($seance->heure_debut);
                        $seanceFin = $this->grilleHoraireService->versMinutes($seance->heure_fin);

                        return $seanceDebut < $finMin && $seanceFin > $debutMin;
                    });
                }
            }
        }

        return $grid;
    }

    /**
     * Prochaine séance de la classe à partir de $maintenant : séance en cours ou à venir
     * aujourd'hui, sinon première séance des jours suivants (en bouclant sur la semaine).
     *
     * @return array{seance: SeanceEmploiDuTemps, en_cours: bool, decalage_jours: int, jour: string}|null
     */
    public function prochaineSeance(Classe $classe, ?Carbon $maintenant = null): ?array
    {
        $maintenant ??= Carbon::now();
        $jours = DisponibiliteProfesseur::JOURS;

        $seancesParJour = $this->seancesClasse($classe)
            ->sortBy(fn ($s) => $this->grilleHoraireService->versMinutes($s->heure_debut))
            ->groupBy('jour');

        if ($seancesParJour->isEmpty()) {
            return null;
        }

        // Carbon : 0 = dimanche, 1 = lundi ... 6 = samedi ; JOURS commence au lundi
        $indexAujourdhui = $maintenant->dayOfWeek - 1; // -1 le dimanche
        $minutesMaintenant = $maintenant->hour * 60 + $maintenant->minute;

        for ($decalage = 0; $decalage <= 7; $decalage++) {
            $index = ($indexAujourdhui + $decalage) % 7;
            if ($index < 0 || $index >= count($jours)) {
                continue; // dimanche : pas de cours
            }
            $jour = $jours[$index];

            foreach ($seancesParJour->get($jour, collect()) as $seance) {
                $debut = $this->grilleHoraireService->versMinutes($seance->heure_debut);
                $fin = $this->grilleHoraireService->versMinutes($seance->heure_fin);

                if ($decalage === 0 && $fin <= $minutesMaintenant) {
                    continue;
                }
                return [
                    'seance' => $seance,
                    'en_cours' => $decalage === 0 && $debut <= $minutesMaintenant,
                    'decalage_jours' => $decalage,
                    'jour' => $jour,
                ];
            }
        }

        return null;
    }
}
