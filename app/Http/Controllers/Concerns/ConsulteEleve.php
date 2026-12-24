<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Controllers\LaTexToPDFController;
use App\Models\Absence;
use App\Models\Assiduite;
use App\Models\Classe;
use App\Models\DevoirMaison;
use App\Models\DisponibiliteProfesseur;
use App\Models\Eleve;
use App\Models\Note;
use App\Models\Paiement;
use App\Models\Retard;
use App\Models\Trimestre;
use App\Services\EmploiDuTempsLectureService;
use App\Services\GrilleHoraireService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * Consultation de l'espace d'un élève (accueil, emploi du temps, notes, devoirs, bulletins),
 * partagée par l'espace élève et l'espace parent. Les vues "espace_eleve.*" reçoivent :
 * - $espace : "eleve" ou "parent" (adapte les libellés) ;
 * - $lien(nom, ...params) : URL d'une page de l'espace pour l'élève consulté.
 */
trait ConsulteEleve
{
    /** Nom de l'espace ("eleve" ou "parent"). */
    abstract protected function espace(): string;

    /** URL d'une page de l'espace (index, emploi-du-temps, notes, devoirs-maison, bulletin) pour cet élève. */
    abstract protected function lienEspace(string $page, Eleve $eleve, array $params = []): string;

    protected function classeDe(Eleve $eleve): ?Classe
    {
        return $eleve->getClasseActuelle()?->loadMissing('promotion.trimestres', 'promotion.cycle');
    }

    private function contexte(Eleve $eleve, ?Classe $classe): array
    {
        return [
            'eleve' => $eleve,
            'classe' => $classe,
            'espace' => $this->espace(),
            'lien' => fn (string $page, ...$params) => $this->lienEspace($page, $eleve, $params),
        ];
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

    protected function vueAccueil(Eleve $eleve, ?Classe $classe, array $extra = [])
    {
        $lecture = app(EmploiDuTempsLectureService::class);

        // Semaine en cours jusqu'au dimanche ; le week-end, on regarde la semaine suivante.
        $debutSemaine = today();
        $finSemaine = $debutSemaine->isWeekend() ? $debutSemaine->copy()->addDays(7) : $debutSemaine->copy()->endOfWeek();
        $devoirsSemaine = $this->devoirsMaisonQuery($classe)->entre($debutSemaine, $finSemaine)->get();

        $prochaine = $classe ? $lecture->prochaineSeance($classe) : null;
        $soldeRestant = $classe ? max(0, $eleve->getSoldeRestant()) : 0;

        return view('espace_eleve.index', array_merge($this->contexte($eleve, $classe), [
            'prochaine' => $prochaine,
            'trimestres' => $this->trimestres($classe),
            'totalFrais' => $classe ? $eleve->getTotalFrais() : 0,
            'totalPaye' => $classe ? $eleve->getTotalPaye() : 0,
            'soldeRestant' => $soldeRestant,
            'bulletinsDisponibles' => $soldeRestant <= 0,
            'devoirsSemaine' => $devoirsSemaine,
            'finSemaine' => $finSemaine,
            'assiduite' => $this->resumeAssiduite($eleve, $classe),
            'derniersPaiements' => $classe
                ? Paiement::valide()->forEleve($eleve->id)->forAnnee($classe->promotion->annee_scolaire_id)
                    ->orderByDesc('date_paiement')->orderByDesc('id')->limit(5)->get()
                : collect(),
        ], $extra));
    }

    /**
     * Absences, retards et sanctions de l'année (périodes du niveau de la classe actuelle).
     *
     * @return array{heures: float, retards: int, sanctions: array<int, string>, evenements: Collection}
     */
    private function resumeAssiduite(Eleve $eleve, ?Classe $classe): array
    {
        $assiduites = Assiduite::with('trimestre')
            ->where('eleve_id', $eleve->id)
            ->whereIn('trimestre_id', $this->trimestres($classe)->pluck('id'))
            ->get();
        $ids = $assiduites->pluck('id');

        $absences = Absence::whereIn('assiduite_id', $ids)->get();
        $retards = Retard::whereIn('assiduite_id', $ids)->get();

        $sanctions = [];
        foreach ($assiduites as $assiduite) {
            $comportement = $assiduite->comportement ?? [];
            foreach (['avertissement' => 'Avertissement', 'blame' => 'Blâme'] as $type => $libelle) {
                foreach (['Travail', 'Discipline'] as $motif) {
                    if (!empty($comportement[$type][$motif])) {
                        $sanctions[] = "{$libelle} ({$motif}) — " . substr((string) $assiduite->trimestre?->intitule, 0, 11);
                    }
                }
            }
        }

        $evenements = $absences->map(fn ($a) => [
                'type' => 'absence',
                'date' => \Illuminate\Support\Carbon::parse($a->date),
                'detail' => "Absence de {$a->nombre_heure} h" . $this->motifAssiduite($a->justification),
            ])
            ->concat($retards->map(fn ($r) => [
                'type' => 'retard',
                'date' => \Illuminate\Support\Carbon::parse($r->date),
                'detail' => 'Retard' . ($r->heure_arrive ? ' (arrivée à ' . substr((string) $r->heure_arrive, 0, 5) . ')' : '')
                    . $this->motifAssiduite($r->justification),
            ]))
            ->sortByDesc('date')
            ->take(5)
            ->values();

        return [
            'heures' => (float) $absences->sum('nombre_heure'),
            'retards' => $retards->count(),
            'sanctions' => $sanctions,
            'evenements' => $evenements,
        ];
    }

    protected function vueDevoirsMaison(Eleve $eleve, ?Classe $classe)
    {
        $devoirs = $this->devoirsMaisonQuery($classe)
            ->whereDate('date_limite', '>=', today()->subDays(30))
            ->get();

        [$aVenir, $passes] = $devoirs->partition(fn ($d) => $d->date_limite->gte(today()));

        return view('espace_eleve.devoirs_maison', array_merge($this->contexte($eleve, $classe), [
            'aVenirParDate' => $aVenir->groupBy(fn ($d) => $d->date_limite->toDateString()),
            'passes' => $passes->sortByDesc('date_limite')->values(),
        ]));
    }

    protected function vueEmploiDuTemps(Eleve $eleve, ?Classe $classe)
    {
        $grilleHoraireService = app(GrilleHoraireService::class);
        $lecture = app(EmploiDuTempsLectureService::class);

        $runs = $classe ? $grilleHoraireService->creneauxPourClasse($classe) : [];
        $grid = $classe ? $lecture->construireGrille($runs, $lecture->seancesClasse($classe)) : [];

        return view('espace_eleve.emploi_du_temps', array_merge($this->contexte($eleve, $classe), [
            'jours' => DisponibiliteProfesseur::JOURS,
            'runs' => $runs,
            'grid' => $grid,
        ]));
    }

    protected function vueNotes(Eleve $eleve, ?Classe $classe)
    {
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

        return view('espace_eleve.notes', array_merge($this->contexte($eleve, $classe), [
            'trimestres' => $trimestres,
            'notesParTrimestre' => $notesParTrimestre,
        ]));
    }

    protected function reponseBulletin(Eleve $eleve, ?Classe $classe, Trimestre $trimestre)
    {
        if (!$classe || $trimestre->promotion_id !== $classe->promotion_id) {
            abort(404);
        }

        $soldeRestant = $eleve->getSoldeRestant();
        if ($soldeRestant > 0) {
            return redirect()->to($this->lienEspace('index', $eleve))->with('notification', [
                'type' => 'warning',
                'message' => 'Le bulletin sera disponible une fois les frais de scolarité entièrement réglés (reste à payer : '
                    . number_format($soldeRestant, 0, ',', ' ') . ' FCFA).',
            ]);
        }

        $data = app(LaTexToPDFController::class)->buildBulletinData($eleve, $classe, $trimestre);

        return Pdf::loadView('pdf.bulletin', $data)
            ->setPaper('a4')
            ->stream('bulletin_' . $eleve->nom . '_' . $eleve->prenom . '.pdf');
    }

    private function motifAssiduite(?string $justification): string
    {
        $justification = trim((string) $justification);

        return ($justification === '' || strcasecmp($justification, 'Absence de justification') === 0)
            ? ' (non justifié)'
            : " — {$justification}";
    }
}
