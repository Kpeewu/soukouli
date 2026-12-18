<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Cours;
use App\Models\DisponibiliteProfesseur;
use App\Models\SeanceEmploiDuTemps;
use App\Services\CoursHoraireSyncService;
use App\Services\EmploiDuTempsGenerationService;
use App\Services\GrilleHoraireService;
use App\Traits\FiltersByCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmploiDuTempsController extends Controller
{
    use FiltersByCycle;

    /**
     * Memes droits que la configuration de la grille horaire : directeur de cycle
     * (pas directeur general) ou secretaire (cycle ou general) - meme regle que
     * CoursController pour la gestion des cours dont decoule l'emploi du temps.
     */
    private function authorizeManageEmploiDuTemps(Classe $classe): void
    {
        $this->authorizeAccessClasse($classe);

        if (!$this->canManageEmploiDuTemps()) {
            abort(403, "Seuls les directeurs de cycle et les secrétaires peuvent construire l'emploi du temps.");
        }
    }

    private function canManageEmploiDuTemps(): bool
    {
        $user = Auth::user();
        $isDirecteurCycle = $user->isDirecteur() && !$user->hasRole('directeur_general');

        return $isDirecteurCycle || $user->isSecretaire();
    }

    /**
     * Page "Emplois du temps des classes" : navigation a plat (cycle > niveau > classe),
     * meme composant que Classes/Cours.
     */
    public function overview()
    {
        return view('emploi_du_temps.overview');
    }

    public function index(Classe $classe, GrilleHoraireService $grilleHoraireService)
    {
        $this->authorizeAccessClasse($classe);

        $classe->loadMissing('promotion.cycle', 'cours.matiere', 'cours.professeur', 'cours.horaires', 'cours.seances');

        $jours = DisponibiliteProfesseur::JOURS;
        $runs = $grilleHoraireService->creneauxPourClasse($classe);
        $seancesCours = $classe->cours->flatMap->seances;
        $seancesDevoirs = SeanceEmploiDuTemps::where('classe_id', $classe->id)
            ->whereNull('cours_id')
            ->get();
        $seances = $seancesCours->merge($seancesDevoirs);

        $coursAvecHeures = $classe->cours->map(function ($c) use ($grilleHoraireService) {
            $heuresPlacees = $c->seances->sum(fn ($s) =>
                ($grilleHoraireService->versMinutes($s->heure_fin) - $grilleHoraireService->versMinutes($s->heure_debut)) / 60
            );
            $c->heures_placees = round($heuresPlacees, 2);
            $c->heures_restantes = round(max(0, (float) $c->heures_semaine - $heuresPlacees), 2);
            return $c;
        });

        // Grille [runIndex][slotIndex][jour] => seance|null, precalculee ici (en minutes,
        // pas en comparaison de chaines "H:i" vs "H:i:s") pour eviter tout piege de format
        // entre les creneaux calcules et les heures stockees en base.
        $grid = [];
        foreach ($runs as $runIndex => $run) {
            foreach ($run as $slotIndex => $slot) {
                $debutMin = $grilleHoraireService->versMinutes($slot['heure_debut']);
                $finMin = $grilleHoraireService->versMinutes($slot['heure_fin']);

                foreach ($jours as $jour) {
                    $grid[$runIndex][$slotIndex][$jour] = $seances->first(function ($seance) use ($jour, $debutMin, $finMin, $grilleHoraireService) {
                        if ($seance->jour !== $jour) {
                            return false;
                        }

                        $seanceDebut = $grilleHoraireService->versMinutes($seance->heure_debut);
                        $seanceFin = $grilleHoraireService->versMinutes($seance->heure_fin);

                        return $seanceDebut < $finMin && $seanceFin > $debutMin;
                    });
                }
            }
        }

        $data = [
            'classe' => $classe,
            'jours' => $jours,
            'runs' => $runs,
            'grid' => $grid,
            'cours' => $coursAvecHeures,
            'conflits' => session('conflits', []),
            'canManage' => $this->canManageEmploiDuTemps(),
        ];

        return view('emploi_du_temps.classe', $data);
    }

    public function placerCreneau(Request $request, Classe $classe, EmploiDuTempsGenerationService $service, CoursHoraireSyncService $sync, GrilleHoraireService $grilleService)
    {
        $this->authorizeManageEmploiDuTemps($classe);

        if ($request->input('placement_type') === 'devoir') {
            return $this->placerDevoir($request, $classe);
        }

        $validated = $request->validate([
            'cours_id' => 'required|exists:cours,id',
            'jour' => 'required|in:' . implode(',', DisponibiliteProfesseur::JOURS),
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
        ]);

        $cours = Cours::where('classe_id', $classe->id)->findOrFail($validated['cours_id']);

        $conflit = $service->verifierConflit($cours, $validated['jour'], $validated['heure_debut'], $validated['heure_fin']);

        if ($conflit) {
            return back()->withInput()->with('notification', ['type' => 'error', 'message' => $conflit]);
        }

        $heuresPlacees = SeanceEmploiDuTemps::where('cours_id', $cours->id)
            ->get()
            ->sum(fn ($s) => ($grilleService->versMinutes($s->heure_fin) - $grilleService->versMinutes($s->heure_debut)) / 60);
        $dureeSlot = ($grilleService->versMinutes($validated['heure_fin']) - $grilleService->versMinutes($validated['heure_debut'])) / 60;

        if ($cours->heures_semaine > 0 && ($heuresPlacees + $dureeSlot) > (float) $cours->heures_semaine) {
            $restantes = max(0, (float) $cours->heures_semaine - $heuresPlacees);
            return back()->withInput()->with('notification', [
                'type' => 'error',
                'message' => "Ce cours a déjà " . number_format($heuresPlacees, 1) . " h placées sur "
                    . number_format((float) $cours->heures_semaine, 1) . " h prévues par semaine."
                    . ($restantes > 0 ? " Il reste " . number_format($restantes, 1) . " h." : " Le quota est atteint."),
            ]);
        }

        SeanceEmploiDuTemps::create([
            'cours_id' => $cours->id,
            'jour' => $validated['jour'],
            'heure_debut' => $validated['heure_debut'],
            'heure_fin' => $validated['heure_fin'],
            'origine' => SeanceEmploiDuTemps::ORIGINE_MANUEL,
        ]);

        $sync->synchroniserCoursIds([$cours->id]);

        return redirect()->route('emploi_du_temps.index', $classe)->with('notification', ['type' => 'success', 'message' => 'Créneau ajouté']);
    }

    private function placerDevoir(Request $request, Classe $classe)
    {
        $validated = $request->validate([
            'libelle_devoir' => 'required|string|max:255',
            'jour'           => 'required|in:' . implode(',', DisponibiliteProfesseur::JOURS),
            'heure_debut'    => 'required|date_format:H:i',
            'heure_fin'      => 'required|date_format:H:i|after:heure_debut',
        ]);

        $conflit = SeanceEmploiDuTemps::where(function ($q) use ($classe) {
                $q->whereHas('cours', fn ($q2) => $q2->where('classe_id', $classe->id))
                  ->orWhere('classe_id', $classe->id);
            })
            ->where('jour', $validated['jour'])
            ->where('heure_debut', '<', $validated['heure_fin'])
            ->where('heure_fin', '>', $validated['heure_debut'])
            ->with('cours.matiere')
            ->first();

        if ($conflit) {
            $nom = $conflit->cours_id
                ? ($conflit->cours->matiere->intitule ?? 'un cours')
                : ($conflit->libelle_devoir ?? 'un devoir');
            return back()->withInput()->with('notification', [
                'type' => 'error',
                'message' => "Ce créneau est déjà occupé par « {$nom} ».",
            ]);
        }

        SeanceEmploiDuTemps::create([
            'classe_id'      => $classe->id,
            'jour'           => $validated['jour'],
            'heure_debut'    => $validated['heure_debut'],
            'heure_fin'      => $validated['heure_fin'],
            'libelle_devoir' => $validated['libelle_devoir'],
            'origine'        => SeanceEmploiDuTemps::ORIGINE_MANUEL,
        ]);

        return redirect()->route('emploi_du_temps.index', $classe)
            ->with('notification', ['type' => 'success', 'message' => 'Créneau de devoir ajouté']);
    }

    public function supprimerCreneau(SeanceEmploiDuTemps $seance, CoursHoraireSyncService $sync)
    {
        $seance->loadMissing('cours.classe');
        $classe = $seance->cours
            ? $seance->cours->classe
            : Classe::findOrFail($seance->classe_id);

        $this->authorizeManageEmploiDuTemps($classe);

        $coursId = $seance->cours_id;
        $seance->delete();

        if ($coursId) {
            $sync->synchroniserCoursIds([$coursId]);
        }

        return redirect()->route('emploi_du_temps.index', $classe)->with('notification', ['type' => 'success', 'message' => 'Créneau supprimé']);
    }

    public function generer(Request $request, Classe $classe, EmploiDuTempsGenerationService $service)
    {
        $this->authorizeManageEmploiDuTemps($classe);

        $inclureSamedi = (bool) $request->input('inclure_samedi', true);

        try {
            $resultat = $service->genererPourClasse($classe, $inclureSamedi);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('emploi_du_temps.index', $classe)
                ->with('notification', ['type' => 'error', 'message' => "La génération a échoué de manière inattendue. Réessayez ou contactez un administrateur."]);
        }

        $nbPlaces = count($resultat['places']);
        $nbConflits = count($resultat['conflits']);

        $message = "{$nbPlaces} créneau(x) généré(s) automatiquement.";
        $type = 'success';

        if ($nbConflits > 0) {
            $message .= " {$nbConflits} conflit(s) à résoudre manuellement (voir ci-dessous).";
            $type = 'warning';
        }

        return redirect()->route('emploi_du_temps.index', $classe)
            ->with('notification', ['type' => $type, 'message' => $message])
            ->with('conflits', $resultat['conflits']);
    }

    public function viderClasse(Classe $classe, CoursHoraireSyncService $sync)
    {
        $this->authorizeManageEmploiDuTemps($classe);

        SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('classe_id', $classe->id))->delete();
        SeanceEmploiDuTemps::where('classe_id', $classe->id)->whereNull('cours_id')->delete();

        $sync->synchroniserClasse($classe);

        return redirect()->route('emploi_du_temps.index', $classe)
            ->with('notification', ['type' => 'success', 'message' => "L'emploi du temps de cette classe a été entièrement effacé"]);
    }

    /**
     * Vue lecture seule pour le professeur connecte : tous ses cours, toutes
     * classes/cycles confondus, regroupes par jour.
     */
    public function monEmploiDuTemps()
    {
        $user = Auth::user();

        if (!$user->isProfesseur() || !$user->professeur) {
            abort(403, "Vous n'avez pas d'emploi du temps.");
        }

        $professeur = $user->professeur;

        $seancesParJour = SeanceEmploiDuTemps::whereHas('cours', fn ($q) => $q->where('professeur_id', $professeur->id))
            ->with('cours.classe.promotion.cycle', 'cours.matiere')
            ->get()
            ->sortBy('heure_debut')
            ->groupBy('jour');

        $data = [
            'professeur' => $professeur,
            'jours' => DisponibiliteProfesseur::JOURS,
            'seancesParJour' => $seancesParJour,
        ];

        return view('emploi_du_temps.mon_emploi_du_temps', $data);
    }
}
