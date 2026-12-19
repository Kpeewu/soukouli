<?php

namespace App\Services;

use App\Models\CoursHoraire;
use App\Models\Pointage;
use App\Models\Professeur;
use App\Models\SeanceEmploiDuTemps;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PointageService
{
    private const JOURS_SEMAINE = [
        1 => 'lundi',
        2 => 'mardi',
        3 => 'mercredi',
        4 => 'jeudi',
        5 => 'vendredi',
        6 => 'samedi',
    ];

    public function seancesDeLaSemaine(Professeur $professeur, Carbon $dateDebutSemaine): array
    {
        $lundi = $dateDebutSemaine->copy()->startOfWeek();

        $seances = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('professeur_id', $professeur->id))
            ->whereNotNull('cours_id')
            ->with('cours.matiere', 'cours.classe')
            ->orderBy('heure_debut')
            ->get();

        $pointagesExistants = Pointage::pourProfesseur($professeur->id)
            ->whereBetween('date', [
                $lundi->toDateString(),
                $lundi->copy()->addDays(5)->toDateString(),
            ])
            ->get()
            ->keyBy(fn ($p) => $p->seance_id . '_' . $p->date->toDateString());

        $semaine = [];

        foreach (self::JOURS_SEMAINE as $offset => $jour) {
            $dateDuJour = $lundi->copy()->addDays($offset - 1);
            $seancesDuJour = $seances->where('jour', $jour)->values();

            $seancesAvecPointage = $seancesDuJour->map(function ($seance) use ($dateDuJour, $pointagesExistants) {
                $cle = $seance->id . '_' . $dateDuJour->toDateString();
                $seance->pointage_existant = $pointagesExistants->get($cle);
                return $seance;
            });

            $semaine[$jour] = [
                'date' => $dateDuJour,
                'seances' => $seancesAvecPointage,
            ];
        }

        return $semaine;
    }

    public function enregistrerPointage(
        SeanceEmploiDuTemps $seance,
        Carbon $date,
        string $statut,
        ?string $commentaire,
        User $saisiPar,
        bool $autoValider = false
    ): Pointage {
        $jourAttendu = self::JOURS_SEMAINE[$date->dayOfWeekIso] ?? null;

        if ($jourAttendu !== $seance->jour) {
            throw new \InvalidArgumentException("La date {$date->toDateString()} ($jourAttendu) ne correspond pas au jour de la séance ({$seance->jour}).");
        }

        if ($date->isAfter(today())) {
            throw new \InvalidArgumentException("Impossible de pointer une séance dans le futur.");
        }

        $debutMinutes = $this->versMinutes($seance->heure_debut);
        $finMinutes = $this->versMinutes($seance->heure_fin);
        $dureeMinutes = $finMinutes - $debutMinutes;

        $data = [
            'professeur_id' => $seance->cours->professeur_id,
            'statut' => $statut,
            'duree_minutes' => $dureeMinutes,
            'commentaire' => $commentaire,
            'saisi_par_id' => $saisiPar->id,
        ];

        if ($autoValider) {
            $data['valide'] = true;
            $data['valide_par_id'] = $saisiPar->id;
            $data['valide_le'] = now();
        }

        return Pointage::updateOrCreate(
            ['seance_id' => $seance->id, 'date' => $date->toDateString()],
            $data
        );
    }

    public function enregistrerPointagesEnMasse(
        array $pointagesData,
        array $dateParJour,
        User $saisiPar,
        bool $autoValider
    ): int {
        $count = 0;

        DB::transaction(function () use ($pointagesData, $dateParJour, $saisiPar, $autoValider, &$count) {
            foreach ($pointagesData as $seanceId => $info) {
                $seance = SeanceEmploiDuTemps::with('cours')->find($seanceId);
                if (!$seance || !$seance->cours) {
                    continue;
                }

                $date = Carbon::parse($dateParJour[$seance->jour] ?? null);
                if (!$date) {
                    continue;
                }

                $statut = $info['statut'] ?? null;
                if (!in_array($statut, [Pointage::STATUT_PRESENT, Pointage::STATUT_ABSENT])) {
                    continue;
                }

                $this->enregistrerPointage(
                    $seance,
                    $date,
                    $statut,
                    $info['commentaire'] ?? null,
                    $saisiPar,
                    $autoValider
                );
                $count++;
            }
        });

        return $count;
    }

    public function validerPointages(array $pointageIds, User $validateur): int
    {
        return Pointage::whereIn('id', $pointageIds)
            ->where('valide', false)
            ->update([
                'valide' => true,
                'valide_par_id' => $validateur->id,
                'valide_le' => now(),
            ]);
    }

    public function bilanMois(Professeur $professeur, Carbon $mois): array
    {
        $debutMois = $mois->copy()->startOfMonth();
        $finMois = $mois->copy()->endOfMonth();

        $pointages = Pointage::pourProfesseur($professeur->id)
            ->whereBetween('date', [$debutMois->toDateString(), $finMois->toDateString()])
            ->get();

        $valides = $pointages->where('valide', true);
        $enAttente = $pointages->where('valide', false);

        $minutesValideesPresent = $valides->where('statut', Pointage::STATUT_PRESENT)->sum('duree_minutes');
        $minutesValideesAbsent = $valides->where('statut', Pointage::STATUT_ABSENT)->sum('duree_minutes');
        $minutesEnAttente = $enAttente->sum('duree_minutes');

        $tauxHoraire = (float) ($professeur->montant_salaire ?? 0);

        return [
            'heures_validees_present' => $minutesValideesPresent / 60,
            'heures_validees_absent' => $minutesValideesAbsent / 60,
            'heures_en_attente' => $minutesEnAttente / 60,
            'nb_pointages_total' => $pointages->count(),
            'nb_pointages_valides' => $valides->count(),
            'nb_pointages_en_attente' => $enAttente->count(),
            'taux_horaire' => $tauxHoraire,
            'salaire_calcule' => round(($minutesValideesPresent / 60) * $tauxHoraire, 2),
            'pointages' => $pointages,
        ];
    }

    public function heuresPrevuesMois(Professeur $professeur, Carbon $mois): float
    {
        $seances = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('professeur_id', $professeur->id))
            ->whereNotNull('cours_id')
            ->get();

        if ($seances->isEmpty()) {
            return $professeur->heures_hebdomadaires * ($mois->copy()->endOfMonth()->day / 7);
        }

        $debut = $mois->copy()->startOfMonth();
        $nbJours = $debut->copy()->endOfMonth()->day;

        $occurrences = array_fill_keys(array_values(self::JOURS_SEMAINE), 0);
        for ($d = 1; $d <= $nbJours; $d++) {
            $iso = Carbon::create($debut->year, $debut->month, $d)->dayOfWeekIso;
            if (isset(self::JOURS_SEMAINE[$iso])) {
                $occurrences[self::JOURS_SEMAINE[$iso]]++;
            }
        }

        $totalMinutes = 0;
        foreach ($seances as $seance) {
            $nbFois = $occurrences[$seance->jour] ?? 0;
            $dureeMinutes = $this->versMinutes($seance->heure_fin) - $this->versMinutes($seance->heure_debut);
            $totalMinutes += $dureeMinutes * $nbFois;
        }

        return $totalMinutes / 60;
    }

    public function montantPrevuParPointage(Professeur $professeur, Carbon $mois): ?float
    {
        $debutMois = $mois->copy()->startOfMonth();
        $finMois = $mois->copy()->endOfMonth();

        $minutesPresent = Pointage::pourProfesseur($professeur->id)
            ->whereBetween('date', [$debutMois->toDateString(), $finMois->toDateString()])
            ->valide()
            ->present()
            ->sum('duree_minutes');

        if ($minutesPresent <= 0) {
            $aDesPointages = Pointage::pourProfesseur($professeur->id)
                ->whereBetween('date', [$debutMois->toDateString(), $finMois->toDateString()])
                ->valide()
                ->exists();

            if (!$aDesPointages) {
                return null;
            }
        }

        $heuresPresent = $minutesPresent / 60;

        return round($heuresPresent * (float) ($professeur->montant_salaire ?? 0), 2);
    }

    public function bilanMoisParCours(Professeur $professeur, Carbon $mois): Collection
    {
        $debutMois = $mois->copy()->startOfMonth();
        $finMois = $mois->copy()->endOfMonth();

        $pointages = Pointage::pourProfesseur($professeur->id)
            ->whereBetween('date', [$debutMois->toDateString(), $finMois->toDateString()])
            ->valide()
            ->present()
            ->with('seance.cours.matiere', 'seance.cours.classe')
            ->get();

        $tauxHoraire = (float) ($professeur->montant_salaire ?? 0);

        return $pointages
            ->filter(fn ($p) => $p->seance && $p->seance->cours)
            ->groupBy(fn ($p) => $p->seance->cours->classe_id)
            ->map(function ($pointagesDeLaClasse) use ($tauxHoraire) {
                $classe = $pointagesDeLaClasse->first()->seance->cours->classe;

                $matieres = $pointagesDeLaClasse
                    ->groupBy(fn ($p) => $p->seance->cours->matiere_id)
                    ->map(function ($pointagesDeLaMatiere) use ($tauxHoraire) {
                        $heures = $pointagesDeLaMatiere->sum('duree_minutes') / 60;

                        return [
                            'matiere' => $pointagesDeLaMatiere->first()->seance->cours->matiere,
                            'heures' => round($heures, 2),
                            'montant' => round($heures * $tauxHoraire, 2),
                        ];
                    })
                    ->sortBy(fn ($m) => $m['matiere']->intitule ?? '')
                    ->values();

                $totalHeures = $matieres->sum('heures');

                return [
                    'classe' => $classe,
                    'total_heures' => round($totalHeures, 2),
                    'total_montant' => round($totalHeures * $tauxHoraire, 2),
                    'matieres' => $matieres,
                ];
            })
            ->sortBy(fn ($b) => $b['classe']->nom ?? '')
            ->values();
    }

    private function versMinutes(string $heure): int
    {
        $parts = explode(':', $heure);
        return (int) $parts[0] * 60 + (int) ($parts[1] ?? 0);
    }
}
