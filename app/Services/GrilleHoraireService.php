<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\GrilleHoraireNiveau;

/**
 * Calcule la grille de creneaux d'une journee de cours a partir de la configuration
 * d'un niveau (plage horaire, duree d'un creneau, pauses). Les pauses decoupent la
 * journee en plages contigues : un cours ne doit jamais etre place a cheval sur une
 * pause, donc chaque plage est traitee independamment par le generateur.
 */
class GrilleHoraireService
{
    /**
     * Decoupe heure_debut -> heure_fin par pas de duree_creneau_minutes, en excluant
     * les pauses. Retourne un tableau de "plages contigues", chacune etant une liste
     * ordonnee de creneaux ['heure_debut' => 'H:i', 'heure_fin' => 'H:i'].
     */
    public function calculerCreneaux(GrilleHoraireNiveau $grille): array
    {
        $grille->loadMissing('pauses');

        $debutJournee = $this->versMinutes($grille->heure_debut);
        $finJournee = $this->versMinutes($grille->heure_fin);
        $duree = (int) $grille->duree_creneau_minutes;

        if ($duree <= 0 || $finJournee <= $debutJournee) {
            return [];
        }

        $pauses = $grille->pauses->map(function ($pause) {
            $debut = $this->versMinutes($pause->heure_debut);
            return ['debut' => $debut, 'fin' => $debut + (int) $pause->duree_minutes];
        })->sortBy('debut')->values();

        $runs = [];
        $run = [];
        $curseur = $debutJournee;

        while ($curseur + $duree <= $finJournee) {
            $creneauFin = $curseur + $duree;

            $pauseChevauchee = $pauses->first(
                fn ($pause) => $pause['debut'] < $creneauFin && $pause['fin'] > $curseur
            );

            if ($pauseChevauchee) {
                if (!empty($run)) {
                    $runs[] = $run;
                    $run = [];
                }
                $curseur = max($curseur + 1, $pauseChevauchee['fin']);
                continue;
            }

            $run[] = [
                'heure_debut' => $this->versHeure($curseur),
                'heure_fin' => $this->versHeure($creneauFin),
            ];
            $curseur = $creneauFin;
        }

        if (!empty($run)) {
            $runs[] = $run;
        }

        return $runs;
    }

    /**
     * Resout la grille du niveau de cette classe (via sa promotion) et calcule ses
     * creneaux. Retourne un tableau vide si aucune grille n'est configuree pour ce
     * niveau : l'appelant doit traiter ce cas comme un blocage, pas un emploi du temps vide.
     */
    public function creneauxPourClasse(Classe $classe): array
    {
        $classe->loadMissing('promotion');

        if (!$classe->promotion) {
            return [];
        }

        $grille = GrilleHoraireNiveau::pourPromotion($classe->promotion);

        if (!$grille) {
            return [];
        }

        return $this->calculerCreneaux($grille);
    }

    public function versMinutes(string $heure): int
    {
        [$h, $m] = array_pad(explode(':', $heure), 2, 0);

        return ((int) $h) * 60 + (int) $m;
    }

    public function versHeure(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
