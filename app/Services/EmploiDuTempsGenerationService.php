<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Cours;
use App\Models\CoursHoraire;
use App\Models\DisponibiliteProfesseur;
use App\Models\GrilleHoraireNiveau;
use App\Models\Professeur;
use App\Models\SeanceEmploiDuTemps;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Generation automatique de l'emploi du temps d'une classe. Pour chaque Cours, le
 * volume hebdomadaire cible (Cours::heures_semaine) est decoupe en seances de 2h
 * concentrees (voir decouperEnSeances), puis chaque seance est une "tache" a
 * placer dans la grille de creneaux du niveau. Les taches sont ordonnees pour
 * traiter en premier les professeurs vacataires (ressource la plus contrainte,
 * disponibilite la plus etroite en premier), puis les permanents comblent le
 * reste. La recherche de creneau utilise un veritable retour en arriere
 * (backtracking) : un placement deja fait peut etre defait pour permettre a une
 * tache suivante de se caser, mais le nombre de retours en arriere est budgete
 * (voir rechercheAvecRetourArriere) pour ne jamais faire tourner une generation
 * indefiniment. Ce qui reste bloque au-dela du budget est remonte comme conflit,
 * sans jamais annuler les placements deja reussis ailleurs.
 */
class EmploiDuTempsGenerationService
{
    private const MAX_BACKTRACK_ATTEMPTS = 500;
    private const BUDGET_TIMEOUT_MS = 3000;

    public function __construct(
        private GrilleHoraireService $grilleHoraireService,
        private CoursHoraireSyncService $coursHoraireSyncService,
    ) {
    }

    /**
     * @return array{places: SeanceEmploiDuTemps[], conflits: array[]}
     */
    public function genererPourClasse(Classe $classe, bool $inclureSamedi = true): array
    {
        $runs = $this->grilleHoraireService->creneauxPourClasse($classe);

        if (empty($runs)) {
            return [
                'places' => [],
                'conflits' => [[
                    'cours_id' => null,
                    'matiere' => null,
                    'jour' => null,
                    'heures_manquantes' => null,
                    'raison' => "La grille horaire n'est pas configurée pour ce niveau.",
                ]],
            ];
        }

        $classe->loadMissing('promotion', 'cours.professeur', 'cours.matiere');
        $coursListe = $classe->cours;
        $coursParId = $coursListe->keyBy('id');

        $grille = $classe->promotion ? GrilleHoraireNiveau::pourPromotion($classe->promotion) : null;
        $dureeCreneauMinutes = (int) ($grille->duree_creneau_minutes ?? 60);

        $joursActifs = $inclureSamedi
            ? CoursHoraire::JOURS
            : array_values(array_diff(CoursHoraire::JOURS, ['samedi']));

        return DB::transaction(function () use ($classe, $coursListe, $coursParId, $runs, $dureeCreneauMinutes, $joursActifs) {
            $coursIds = $coursListe->pluck('id');

            // Seules les seances auto sont effacees : les placements manuels sont des
            // contraintes fixes que l'algorithme doit respecter, jamais ecraser.
            SeanceEmploiDuTemps::whereIn('cours_id', $coursIds)->auto()->delete();

            $classeOccupee = $this->chargerOccupationClasse($coursIds, $classe->id);

            $professeurIds = $coursListe->pluck('professeur_id')->filter()->unique()->values();
            $professeurOccupee = $this->chargerOccupationProfesseurs($professeurIds);
            $joursUtilisesParCours = $this->chargerJoursUtilisesParCours($coursIds);

            $taches = $this->construireTaches($coursListe, $dureeCreneauMinutes);
            $dispoMinutes = $this->calculerDisponibiliteMinutesParProfesseur($professeurIds);
            $taches = $this->trierTaches($taches, $coursParId, $dispoMinutes);

            [$frames, $conflits] = $this->rechercheAvecRetourArriere(
                $taches, $runs, $coursParId, $classeOccupee, $professeurOccupee, $joursUtilisesParCours, $joursActifs
            );

            $places = [];
            foreach ($frames as $idx => $frame) {
                if ($frame['choisi'] === null) {
                    continue;
                }

                $tache = $taches[$idx];
                $places[] = SeanceEmploiDuTemps::create([
                    'cours_id' => $tache['cours_id'],
                    'jour' => $frame['choisi']['jour'],
                    'heure_debut' => $frame['choisi']['heure_debut'],
                    'heure_fin' => $frame['choisi']['heure_fin'],
                    'origine' => SeanceEmploiDuTemps::ORIGINE_AUTO,
                ]);
            }

            // Toujours en tout dernier, dans la meme transaction : cache et emploi
            // du temps restent atomiquement coherents.
            $this->coursHoraireSyncService->synchroniserCoursIds($coursIds);

            $conflits = $this->enrichirConflits($conflits, $classe);

            return ['places' => $places, 'conflits' => $conflits];
        });
    }

    /**
     * Verification ponctuelle utilisee par le placement manuel : retourne un message
     * d'erreur francais si le placement viole une des regles, sinon null.
     */
    public function verifierConflit(Cours $cours, string $jour, string $heureDebut, string $heureFin, ?int $excludeSeanceId = null): ?string
    {
        $classeConflit = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('classe_id', $cours->classe_id))
            ->where('jour', $jour)
            ->where('heure_debut', '<', $heureFin)
            ->where('heure_fin', '>', $heureDebut)
            ->when($excludeSeanceId, fn ($q) => $q->where('id', '!=', $excludeSeanceId))
            ->with('cours.matiere')
            ->first();

        if ($classeConflit) {
            $libelle = $classeConflit->cours->matiere->intitule ?? $classeConflit->cours->nom;
            return "La classe a déjà {$libelle} à cette heure.";
        }

        $devoirConflit = SeanceEmploiDuTemps::where('classe_id', $cours->classe_id)
            ->whereNull('cours_id')
            ->where('jour', $jour)
            ->where('heure_debut', '<', $heureFin)
            ->where('heure_fin', '>', $heureDebut)
            ->when($excludeSeanceId, fn ($q) => $q->where('id', '!=', $excludeSeanceId))
            ->first();

        if ($devoirConflit) {
            return "Un devoir (« " . ($devoirConflit->libelle_devoir ?? 'Devoir') . " ») occupe déjà ce créneau.";
        }

        if ($cours->professeur_id) {
            $professeurConflit = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('professeur_id', $cours->professeur_id))
                ->where('jour', $jour)
                ->where('heure_debut', '<', $heureFin)
                ->where('heure_fin', '>', $heureDebut)
                ->when($excludeSeanceId, fn ($q) => $q->where('id', '!=', $excludeSeanceId))
                ->with('cours.classe')
                ->first();

            if ($professeurConflit) {
                $classeNom = $professeurConflit->cours->classe->nom ?? 'une autre classe';
                return "Ce professeur enseigne déjà {$classeNom} à cette heure.";
            }

            $professeur = $cours->professeur;

            if ($professeur && $professeur->disponibilite_non_configuree) {
                return 'Professeur vacataire sans disponibilité déclarée.';
            }

            if ($professeur && !$professeur->estDisponiblePour($jour, $heureDebut, $heureFin)) {
                return 'Ce créneau est hors des disponibilités déclarées de ce professeur.';
            }
        }

        return null;
    }

    /**
     * Decoupe un volume hebdomadaire d'heures en une liste de durees de seance (en
     * minutes), en privilegiant des blocs "2h" arrondis a la granularite du
     * creneau : le plus grand multiple de $dureeCreneauMinutes <= 120. Minimise le
     * nombre de seances (blocs pleins d'abord, puis un reliquat).
     *
     * @return int[]
     */
    public function decouperEnSeances(float $heuresSemaine, int $dureeCreneauMinutes): array
    {
        $totalMinutes = (int) round($heuresSemaine * 60);

        if ($totalMinutes <= 0 || $dureeCreneauMinutes <= 0) {
            return [];
        }

        $blocCible = max($dureeCreneauMinutes, intdiv(120, $dureeCreneauMinutes) * $dureeCreneauMinutes);

        $blocs = [];
        $reste = $totalMinutes;

        while ($reste >= $blocCible) {
            $blocs[] = $blocCible;
            $reste -= $blocCible;
        }

        if ($reste > 0) {
            $resteArrondi = intdiv($reste, $dureeCreneauMinutes) * $dureeCreneauMinutes;
            if ($resteArrondi > 0) {
                $blocs[] = $resteArrondi;
            }
            // Un reliquat < 1 creneau est ignore : il ne peut de toute facon pas etre place.
        }

        return $blocs;
    }

    /**
     * Une tache = un (cours, bloc) a placer. Representee par un simple tableau
     * associatif, dans l'esprit du reste du service (conflits, candidats, etc.).
     *
     * @return array[] ['cours_id','professeur_id','libelle','duree_minutes','bloc_index']
     */
    private function construireTaches(Collection $coursListe, int $dureeCreneauMinutes): array
    {
        $taches = [];

        foreach ($coursListe as $cours) {
            $blocs = $this->decouperEnSeances((float) $cours->heures_semaine, $dureeCreneauMinutes);

            foreach ($blocs as $i => $duree) {
                $taches[] = [
                    'cours_id' => $cours->id,
                    'professeur_id' => $cours->professeur_id,
                    'libelle' => $cours->matiere->intitule ?? $cours->nom,
                    'duree_minutes' => $duree,
                    'bloc_index' => $i,
                ];
            }
        }

        return $taches;
    }

    /**
     * Disponibilite hebdomadaire totale (en minutes) declaree par chaque professeur,
     * utilisee pour ordonner les vacataires du plus contraint (le moins de minutes
     * disponibles) au moins contraint.
     */
    private function calculerDisponibiliteMinutesParProfesseur(Collection $professeurIds): array
    {
        if ($professeurIds->isEmpty()) {
            return [];
        }

        $totaux = [];

        DisponibiliteProfesseur::whereIn('professeur_id', $professeurIds)->get()
            ->each(function (DisponibiliteProfesseur $d) use (&$totaux) {
                $totaux[$d->professeur_id] = ($totaux[$d->professeur_id] ?? 0)
                    + ($this->grilleHoraireService->versMinutes($d->heure_fin)
                       - $this->grilleHoraireService->versMinutes($d->heure_debut));
            });

        return $totaux;
    }

    /**
     * Trie les taches : vacataires d'abord (groupe 0), permanents et cours sans
     * professeur ensuite (groupe 1). Dans le groupe vacataire, le professeur le
     * moins disponible passe en premier (primaire), duree du bloc decroissante en
     * tie-break. Dans l'autre groupe, duree du bloc decroissante (les plus gros
     * blocs, les plus difficiles a caser, sont tentes en premier).
     */
    private function trierTaches(array $taches, Collection $coursParId, array $dispoMinutesParProfesseur): array
    {
        $estVacataire = function (array $tache) use ($coursParId) {
            $professeur = $coursParId[$tache['cours_id']]->professeur ?? null;
            return $professeur && $professeur->type === Professeur::TYPE_VACATAIRE;
        };

        usort($taches, function (array $a, array $b) use ($estVacataire, $dispoMinutesParProfesseur) {
            $groupeA = $estVacataire($a) ? 0 : 1;
            $groupeB = $estVacataire($b) ? 0 : 1;

            if ($groupeA !== $groupeB) {
                return $groupeA <=> $groupeB;
            }

            if ($groupeA === 0) {
                $dA = $dispoMinutesParProfesseur[$a['professeur_id']] ?? 0;
                $dB = $dispoMinutesParProfesseur[$b['professeur_id']] ?? 0;

                return $dA <=> $dB ?: $b['duree_minutes'] <=> $a['duree_minutes'];
            }

            return $b['duree_minutes'] <=> $a['duree_minutes'];
        });

        return $taches;
    }

    /**
     * Genere TOUS les blocs candidats valides (classe libre + professeur libre +
     * disponibilite vacataire respectee) pour une duree donnee, un jour a la fois,
     * dans l'ordre : jours encore neufs pour ce cours d'abord, jours deja utilises
     * par ce meme cours ensuite (double-emploi en dernier recours seulement). Le
     * retour en arriere a ainsi toujours des alternatives a essayer.
     */
    private function genererCandidats(
        int $dureeMinutes,
        array $runs,
        ?Professeur $professeur,
        array $classeOccupeeParJour,
        array $professeurOccupeeParJour,
        array $joursDejaUtilisesParCeCours,
        array $joursActifs
    ): array {
        $joursPreferes = array_values(array_diff($joursActifs, $joursDejaUtilisesParCeCours));
        $joursDoublon = array_values(array_intersect($joursActifs, $joursDejaUtilisesParCeCours));
        $ordreJours = array_merge($joursPreferes, $joursDoublon);

        $candidats = [];

        foreach ($ordreJours as $jour) {
            $occClasse = $classeOccupeeParJour[$jour] ?? [];
            $occProf = $professeurOccupeeParJour[$jour] ?? [];

            foreach ($runs as $run) {
                $accumulated = 0;
                $debutBloc = null;

                foreach ($run as $slot) {
                    $debutMin = $this->grilleHoraireService->versMinutes($slot['heure_debut']);
                    $finMin = $this->grilleHoraireService->versMinutes($slot['heure_fin']);

                    $libre = !$this->chevauche($debutMin, $finMin, $occClasse)
                        && !$this->chevauche($debutMin, $finMin, $occProf)
                        && (!$professeur || $professeur->estDisponiblePour($jour, $slot['heure_debut'], $slot['heure_fin']));

                    if (!$libre) {
                        $accumulated = 0;
                        $debutBloc = null;
                        continue;
                    }

                    if ($accumulated === 0) {
                        $debutBloc = $debutMin;
                    }

                    $accumulated += $finMin - $debutMin;

                    if ($accumulated >= $dureeMinutes) {
                        $candidats[] = [
                            'jour' => $jour,
                            'heure_debut' => $this->grilleHoraireService->versHeure($debutBloc),
                            'heure_fin' => $this->grilleHoraireService->versHeure($debutBloc + $dureeMinutes),
                        ];
                        // On continue de chercher d'AUTRES candidats dans le meme run,
                        // au cas ou le backtracking ait besoin d'alternatives.
                        $accumulated = 0;
                        $debutBloc = null;
                    }
                }
            }
        }

        return $candidats;
    }

    /**
     * Recherche avec retour en arriere budgete : essaie les taches dans l'ordre,
     * recule et retente la precedente si la tache courante n'a aucun candidat.
     * Au-dela de MAX_BACKTRACK_ATTEMPTS retours en arriere OU BUDGET_TIMEOUT_MS
     * ecoules, bascule definitivement en mode degrade (plus aucun recul possible
     * ensuite) pour garantir une terminaison rapide quel que soit le cas.
     *
     * @return array{0: array<int,array>, 1: array[]} [frames indexees par position de tache, conflits]
     */
    private function rechercheAvecRetourArriere(
        array $taches,
        array $runs,
        Collection $coursParId,
        array $classeOccupee,
        array $professeurOccupee,
        array $joursUtilisesParCours,
        array $joursActifs
    ): array {
        $debutChrono = microtime(true);
        $backtracks = 0;
        $modeDegrade = false;

        $frames = [];
        $conflits = [];
        $n = count($taches);
        $i = 0;
        // Index le plus bas encore ouvert au recul : une tache definitivement
        // conflictuelle (frame supprimee) ne doit plus jamais etre revisitee par
        // un recul ulterieur, sinon on tenterait d'annuler un candidat qui n'existe
        // plus, et la meme tache pourrait se retrouver conflictuelle plusieurs fois.
        $plancher = 0;

        while ($i < $n) {
            $tache = $taches[$i];
            $cours = $coursParId[$tache['cours_id']];
            $professeur = $cours->professeur;

            if ($professeur && $professeur->disponibilite_non_configuree) {
                $profNom = trim($professeur->nom . ' ' . $professeur->prenom);
                $conflits[] = $this->construireConflit(
                    $tache,
                    "{$profNom} n'a pas encore déclaré ses disponibilités. Configurez-les pour placer ce cours automatiquement.",
                    $professeur
                );
                unset($frames[$i]);
                $i++;
                continue;
            }

            if (!isset($frames[$i])) {
                $candidats = $this->genererCandidats(
                    $tache['duree_minutes'],
                    $runs,
                    $professeur,
                    $classeOccupee,
                    $professeur ? ($professeurOccupee[$professeur->id] ?? []) : [],
                    array_keys(array_filter($joursUtilisesParCours[$tache['cours_id']] ?? [])),
                    $joursActifs
                );
                $frames[$i] = ['candidats' => $candidats, 'curseur' => 0, 'choisi' => null];
            }

            if ($frames[$i]['curseur'] < count($frames[$i]['candidats'])) {
                $candidat = $frames[$i]['candidats'][$frames[$i]['curseur']];
                $frames[$i]['curseur']++;
                $this->appliquerCandidat($candidat, $tache, $professeur, $classeOccupee, $professeurOccupee, $joursUtilisesParCours);
                $frames[$i]['choisi'] = $candidat;

                // Un nouveau choix vient d'etre (re)commis a la position i : toute
                // tache suivante deja visitee avant ce recul a une liste de
                // candidats perimee (calculee sous l'ancien etat). On la purge pour
                // forcer sa regeneration au prochain passage.
                foreach (array_keys($frames) as $j) {
                    if ($j > $i) {
                        unset($frames[$j]);
                    }
                }

                $i++;
                continue;
            }

            // Plus aucun candidat pour la tache i.
            $frames[$i]['choisi'] = null;

            if ($modeDegrade || $i === $plancher) {
                $dureeH = round($tache['duree_minutes'] / 60, 1);
                $detailProf = $professeur ? ' ou hors des disponibilités du professeur' : '';
                $conflits[] = $this->construireConflit(
                    $tache,
                    "Aucun créneau de {$dureeH}h n'est libre pour {$tache['libelle']}. Tous les créneaux disponibles sont occupés{$detailProf}.",
                    $professeur
                );
                unset($frames[$i]);
                $plancher = max($plancher, $i + 1);
                $i++;
                continue;
            }

            $backtracks++;
            $tempsEcouleMs = (microtime(true) - $debutChrono) * 1000;

            if ($backtracks > self::MAX_BACKTRACK_ATTEMPTS || $tempsEcouleMs > self::BUDGET_TIMEOUT_MS) {
                $modeDegrade = true;
                $dureeH = round($tache['duree_minutes'] / 60, 1);
                $conflits[] = $this->construireConflit(
                    $tache,
                    "L'algorithme n'a pas trouvé d'arrangement compatible pour ce bloc de {$dureeH}h. Placez-le manuellement.",
                    $professeur
                );
                unset($frames[$i]);
                $i++;
                continue;
            }

            // Defaire le placement precedent et retenter sa prochaine piste.
            $i--;
            $tachePrecedente = $taches[$i];
            $professeurPrecedent = $coursParId[$tachePrecedente['cours_id']]->professeur;
            $this->annulerCandidat($frames[$i]['choisi'], $tachePrecedente, $professeurPrecedent, $classeOccupee, $professeurOccupee, $joursUtilisesParCours);
        }

        return [$frames, $conflits];
    }

    private function appliquerCandidat(array $candidat, array $tache, ?Professeur $professeur, array &$classeOccupee, array &$professeurOccupee, array &$joursUtilisesParCours): void
    {
        $debutMin = $this->grilleHoraireService->versMinutes($candidat['heure_debut']);
        $finMin = $this->grilleHoraireService->versMinutes($candidat['heure_fin']);
        $jour = $candidat['jour'];

        $classeOccupee[$jour][] = [$debutMin, $finMin];

        if ($professeur) {
            $professeurOccupee[$professeur->id][$jour][] = [$debutMin, $finMin];
        }

        $joursUtilisesParCours[$tache['cours_id']][$jour] = ($joursUtilisesParCours[$tache['cours_id']][$jour] ?? 0) + 1;
    }

    private function annulerCandidat(?array $candidat, array $tache, ?Professeur $professeur, array &$classeOccupee, array &$professeurOccupee, array &$joursUtilisesParCours): void
    {
        if ($candidat === null) {
            return;
        }

        $jour = $candidat['jour'];

        array_pop($classeOccupee[$jour]);

        if ($professeur) {
            array_pop($professeurOccupee[$professeur->id][$jour]);
        }

        $joursUtilisesParCours[$tache['cours_id']][$jour]--;
    }

    private function construireConflit(array $tache, string $raison, ?Professeur $professeur = null): array
    {
        return [
            'cours_id' => $tache['cours_id'],
            'matiere' => $tache['libelle'],
            'professeur' => $professeur ? trim($professeur->nom . ' ' . $professeur->prenom) : null,
            'duree_heures' => round($tache['duree_minutes'] / 60, 2),
            'heures_manquantes' => round($tache['duree_minutes'] / 60, 2),
            'raison' => $raison,
            'blocages' => [],
        ];
    }

    private function enrichirConflits(array $conflits, Classe $classe): array
    {
        if (empty($conflits)) {
            return $conflits;
        }

        $seancesClasse = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('classe_id', $classe->id))
            ->with('cours.matiere', 'cours.professeur')
            ->get();

        $devoirsClasse = SeanceEmploiDuTemps::where('classe_id', $classe->id)
            ->whereNull('cours_id')
            ->get();

        $coursParId = Cours::where('classe_id', $classe->id)
            ->with('matiere', 'professeur')
            ->get()
            ->keyBy('id');

        $fmt = fn (string $t) => substr($t, 0, 5);

        foreach ($conflits as &$conflit) {
            $blocagesClasse = [];
            $blocagesProf = [];
            $coursId = $conflit['cours_id'];
            $cours = $coursParId[$coursId] ?? null;

            if (!$cours) {
                continue;
            }

            foreach (CoursHoraire::JOURS as $jour) {
                $occupantsJour = $seancesClasse->where('jour', $jour)
                    ->filter(fn ($s) => $s->cours_id !== $coursId)
                    ->sortBy('heure_debut');

                foreach ($occupantsJour as $seance) {
                    $nom = $seance->cours->matiere->intitule ?? $seance->cours->nom;
                    $blocagesClasse[] = [
                        'jour' => $jour,
                        'heure' => $fmt($seance->heure_debut) . '–' . $fmt($seance->heure_fin),
                        'label' => $nom,
                    ];
                }

                foreach ($devoirsClasse->where('jour', $jour)->sortBy('heure_debut') as $devoir) {
                    $blocagesClasse[] = [
                        'jour' => $jour,
                        'heure' => $fmt($devoir->heure_debut) . '–' . $fmt($devoir->heure_fin),
                        'label' => '« ' . $devoir->libelle_devoir . ' »',
                    ];
                }
            }

            if ($cours->professeur_id) {
                $seancesProf = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q
                        ->where('professeur_id', $cours->professeur_id)
                        ->where('classe_id', '!=', $classe->id))
                    ->with('cours.matiere', 'cours.classe')
                    ->get();

                foreach ($seancesProf as $seance) {
                    $nom = $seance->cours->matiere->intitule ?? $seance->cours->nom;
                    $classeNom = $seance->cours->classe->nom ?? '?';
                    $blocagesProf[] = [
                        'jour' => $seance->jour,
                        'heure' => $fmt($seance->heure_debut) . '–' . $fmt($seance->heure_fin),
                        'label' => $nom . ' (' . $classeNom . ')',
                    ];
                }
            }

            $conflit['blocages_classe'] = array_slice($blocagesClasse, 0, 8);
            $conflit['blocages_classe_reste'] = max(0, count($blocagesClasse) - 8);
            $conflit['blocages_prof'] = array_slice($blocagesProf, 0, 5);
            $conflit['blocages_prof_reste'] = max(0, count($blocagesProf) - 5);
        }
        unset($conflit);

        return $conflits;
    }

    private function chevauche(int $debut, int $fin, array $intervalles): bool
    {
        foreach ($intervalles as [$iDebut, $iFin]) {
            if ($debut < $iFin && $fin > $iDebut) {
                return true;
            }
        }

        return false;
    }

    /**
     * Occupation actuelle de la classe (seances deja en base pour ces cours, c-a-d les
     * placements manuels puisque les seances auto viennent d'etre effacees), par jour.
     */
    private function chargerOccupationClasse($coursIds, int $classeId): array
    {
        $occupation = [];

        SeanceEmploiDuTemps::whereIn('cours_id', $coursIds)->get()->each(function (SeanceEmploiDuTemps $seance) use (&$occupation) {
            $occupation[$seance->jour][] = [
                $this->grilleHoraireService->versMinutes($seance->heure_debut),
                $this->grilleHoraireService->versMinutes($seance->heure_fin),
            ];
        });

        SeanceEmploiDuTemps::where('classe_id', $classeId)
            ->whereNull('cours_id')
            ->get()
            ->each(function (SeanceEmploiDuTemps $seance) use (&$occupation) {
                $occupation[$seance->jour][] = [
                    $this->grilleHoraireService->versMinutes($seance->heure_debut),
                    $this->grilleHoraireService->versMinutes($seance->heure_fin),
                ];
            });

        return $occupation;
    }

    /**
     * Occupation globale (toutes classes/cycles confondus) de chaque professeur concerne,
     * par professeur puis par jour : un professeur peut intervenir dans plusieurs
     * cycles/niveaux/classes, donc ses engagements doivent etre verifies partout.
     */
    private function chargerOccupationProfesseurs($professeurIds): array
    {
        if ($professeurIds->isEmpty()) {
            return [];
        }

        $occupation = [];

        SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->whereIn('professeur_id', $professeurIds))
            ->with('cours')
            ->get()
            ->each(function (SeanceEmploiDuTemps $seance) use (&$occupation) {
                $professeurId = $seance->cours->professeur_id;
                $occupation[$professeurId][$seance->jour][] = [
                    $this->grilleHoraireService->versMinutes($seance->heure_debut),
                    $this->grilleHoraireService->versMinutes($seance->heure_fin),
                ];
            });

        return $occupation;
    }

    /**
     * Nombre de seances deja placees (seances manuelles restantes, les auto ayant
     * ete effacees) par cours et par jour, pour que genererCandidats sache quels
     * jours sont deja "utilises" par un cours avant de preferer un jour neuf.
     */
    private function chargerJoursUtilisesParCours($coursIds): array
    {
        $map = [];

        SeanceEmploiDuTemps::whereIn('cours_id', $coursIds)->get()->each(function (SeanceEmploiDuTemps $s) use (&$map) {
            $map[$s->cours_id][$s->jour] = ($map[$s->cours_id][$s->jour] ?? 0) + 1;
        });

        return $map;
    }
}
