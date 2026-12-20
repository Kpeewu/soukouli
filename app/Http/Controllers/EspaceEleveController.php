<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\DevoirMaison;
use App\Models\DisponibiliteProfesseur;
use App\Models\Eleve;
use App\Models\Note;
use App\Models\Trimestre;
use App\Services\EmploiDuTempsLectureService;
use App\Services\GrilleHoraireService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Espace personnel d'un élève connecté : emploi du temps, notes et bulletins.
 */
class EspaceEleveController extends Controller
{
    /**
     * @return array{0: Eleve, 1: Classe|null}
     */
    private function eleveConnecte(): array
    {
        $user = Auth::user();
        if (!$user->isEleve() || !$user->eleve) {
            abort(403, 'Cet espace est réservé aux élèves.');
        }

        $eleve = $user->eleve;

        return [$eleve, $eleve->getClasseActuelle()?->loadMissing('promotion.trimestres', 'promotion.cycle')];
    }

    private function trimestres(?Classe $classe): Collection
    {
        return $classe?->promotion?->trimestres->sortBy('id')->values() ?? collect();
    }

    /** Devoirs de maison des cours de la classe (requête vide sans classe). */
    private function devoirsMaisonQuery(?Classe $classe)
    {
        return DevoirMaison::with('cours.matiere', 'cours.professeur')
            ->whereHas('cours', fn ($q) => $q->where('classe_id', $classe?->id ?? 0))
            ->orderBy('date_limite')
            ->orderBy('id');
    }

    public function index(EmploiDuTempsLectureService $lecture)
    {
        [$eleve, $classe] = $this->eleveConnecte();

        // Semaine en cours jusqu'au dimanche ; le week-end, on regarde la semaine suivante.
        $debutSemaine = today();
        $finSemaine = $debutSemaine->isWeekend() ? $debutSemaine->copy()->addDays(7) : $debutSemaine->copy()->endOfWeek();
        $devoirsSemaine = $this->devoirsMaisonQuery($classe)->entre($debutSemaine, $finSemaine)->get();

        $prochaine = $classe ? $lecture->prochaineSeance($classe) : null;
        $soldeRestant = $classe ? max(0, $eleve->getSoldeRestant()) : 0;

        return view('espace_eleve.index', [
            'eleve' => $eleve,
            'classe' => $classe,
            'prochaine' => $prochaine,
            'trimestres' => $this->trimestres($classe),
            'totalFrais' => $classe ? $eleve->getTotalFrais() : 0,
            'totalPaye' => $classe ? $eleve->getTotalPaye() : 0,
            'soldeRestant' => $soldeRestant,
            'bulletinsDisponibles' => $soldeRestant <= 0,
            'devoirsSemaine' => $devoirsSemaine,
            'finSemaine' => $finSemaine,
        ]);
    }

    public function devoirsMaison()
    {
        [$eleve, $classe] = $this->eleveConnecte();

        $devoirs = $this->devoirsMaisonQuery($classe)
            ->whereDate('date_limite', '>=', today()->subDays(30))
            ->get();

        [$aVenir, $passes] = $devoirs->partition(fn ($d) => $d->date_limite->gte(today()));

        return view('espace_eleve.devoirs_maison', [
            'eleve' => $eleve,
            'classe' => $classe,
            'aVenirParDate' => $aVenir->groupBy(fn ($d) => $d->date_limite->toDateString()),
            'passes' => $passes->sortByDesc('date_limite')->values(),
        ]);
    }

    public function emploiDuTemps(GrilleHoraireService $grilleHoraireService, EmploiDuTempsLectureService $lecture)
    {
        [$eleve, $classe] = $this->eleveConnecte();

        $runs = $classe ? $grilleHoraireService->creneauxPourClasse($classe) : [];
        $grid = $classe ? $lecture->construireGrille($runs, $lecture->seancesClasse($classe)) : [];

        return view('espace_eleve.emploi_du_temps', [
            'eleve' => $eleve,
            'classe' => $classe,
            'jours' => DisponibiliteProfesseur::JOURS,
            'runs' => $runs,
            'grid' => $grid,
        ]);
    }

    public function notes()
    {
        [$eleve, $classe] = $this->eleveConnecte();

        $trimestres = $this->trimestres($classe);

        $notes = Note::with('evaluation.cours.matiere')
            ->where('eleve_id', $eleve->id)
            ->whereIn('trimestre_id', $trimestres->pluck('id'))
            ->get();

        // Une note reportée suite à un changement de classe remplace sa note d'origine
        $idsSources = $notes->pluck('note_source_id')->filter()->unique();
        $notes = $notes->reject(fn ($note) => $idsSources->contains($note->id) || !$note->evaluation);

        // [trimestre_id => [matiere => notes triées par date]]
        $notesParTrimestre = $notes
            ->groupBy('trimestre_id')
            ->map(fn ($notesTrimestre) => $notesTrimestre
                ->sortBy(fn ($n) => $n->evaluation->date)
                ->groupBy(fn ($n) => $n->evaluation->cours->matiere->intitule ?? $n->evaluation->cours->nom ?? 'Autre')
                ->sortKeys());

        return view('espace_eleve.notes', [
            'eleve' => $eleve,
            'classe' => $classe,
            'trimestres' => $trimestres,
            'notesParTrimestre' => $notesParTrimestre,
        ]);
    }

    public function bulletin(Trimestre $trimestre)
    {
        [$eleve, $classe] = $this->eleveConnecte();

        if (!$classe || $trimestre->promotion_id !== $classe->promotion_id) {
            abort(404);
        }

        $soldeRestant = $eleve->getSoldeRestant();
        if ($soldeRestant > 0) {
            return redirect()->route('espace-eleve.index')->with('notification', [
                'type' => 'warning',
                'message' => 'Votre bulletin sera disponible une fois les frais de scolarité entièrement réglés (reste à payer : '
                    . number_format($soldeRestant, 0, ',', ' ') . ' FCFA).',
            ]);
        }

        $data = app(LaTexToPDFController::class)->buildBulletinData($eleve, $classe, $trimestre);

        return Pdf::loadView('pdf.bulletin', $data)
            ->setPaper('a4')
            ->stream('bulletin_' . $eleve->nom . '_' . $eleve->prenom . '.pdf');
    }
}
