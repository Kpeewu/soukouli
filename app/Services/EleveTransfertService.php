<?php

namespace App\Services;

use App\Models\Assiduite;
use App\Models\Classe;
use App\Models\Cours;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Note;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EleveTransfertService
{
    /**
     * Change l'élève de classe au sein de la même promotion (changement de
     * groupe en cours d'année, ex: 6ème A -> 6ème B).
     *
     * Les notes de devoir et de composition déjà saisies sont reportées vers
     * les cours équivalents (même matière) de la nouvelle classe : un devoir
     * étant en général donné le même jour à toutes les classes d'une
     * promotion (l'écran de création d'évaluation crée une évaluation par
     * classe en une seule action), on rattache la note à l'évaluation native
     * déjà existante de la nouvelle classe (même type/date/barème) quand elle
     * existe, pour que la note apparaisse directement dans la liste de
     * notes de la nouvelle classe plutôt que dans une évaluation séparée. Une
     * évaluation n'est créée que si la nouvelle classe n'a vraiment aucune
     * évaluation correspondante.
     *
     * Les notes d'interrogation ne sont pas reportées et restent attachées à
     * l'ancien cours. L'assiduité, les retards et les absences suivent déjà
     * l'élève automatiquement car ils sont rattachés au trimestre (et non à
     * la classe), qui ne change pas puisque la promotion reste la même.
     *
     * @return array{notes_reportees: int, ancienne_classe: string, nouvelle_classe: string}
     */
    public function changerClasse(Eleve $eleve, Classe $ancienneClasse, Classe $nouvelleClasse): array
    {
        if ($ancienneClasse->id === $nouvelleClasse->id) {
            return ['notes_reportees' => 0, 'ancienne_classe' => $ancienneClasse->nom, 'nouvelle_classe' => $nouvelleClasse->nom];
        }

        if ($ancienneClasse->promotion_id !== $nouvelleClasse->promotion_id) {
            throw new InvalidArgumentException('Les deux classes doivent appartenir à la même promotion.');
        }

        return DB::transaction(function () use ($eleve, $ancienneClasse, $nouvelleClasse) {
            $notes = Note::where('eleve_id', $eleve->id)
                ->whereHas('evaluation', function ($query) use ($ancienneClasse) {
                    $query->whereIn('type', ['devoir', 'composition'])
                        ->whereHas('cours', fn ($q) => $q->where('classe_id', $ancienneClasse->id));
                })
                ->with(['evaluation.cours.matiere', 'evaluation.source.cours.matiere'])
                ->get();

            $notesReportees = 0;

            foreach ($notes as $note) {
                if ($this->reporterNote($note, $ancienneClasse, $nouvelleClasse, $note->trimestre_id)) {
                    $notesReportees++;
                }
            }

            $eleve->classes()->detach($ancienneClasse->id);
            $eleve->classes()->attach($nouvelleClasse->id);

            return [
                'notes_reportees' => $notesReportees,
                'ancienne_classe' => $ancienneClasse->nom,
                'nouvelle_classe' => $nouvelleClasse->nom,
            ];
        });
    }

    /**
     * Change l'élève de série (ex: Tle D A -> Tle C A) : même niveau, même cycle,
     * même année scolaire, mais promotion différente.
     *
     * Les trimestres appartenant à la promotion, ceux de l'ancienne série ne sont
     * pas ceux de la nouvelle : ils sont mis en correspondance par position
     * (1er trimestre -> 1er trimestre, etc.).
     *
     * - $migrerNotes = true : toutes les notes (devoir, composition et interrogation)
     *   des trimestres de l'ancienne série sont reportées dans la nouvelle classe,
     *   sur le trimestre correspondant, pour les matières présentes dans la nouvelle
     *   série. Les notes des matières absentes de la nouvelle série sont ignorées.
     * - $migrerNotes = false : aucune note n'est reportée ; l'élève n'aura aucune
     *   note dans sa nouvelle série pour les trimestres déjà effectués.
     *
     * Dans les deux cas les notes d'origine sont conservées (historique de
     * l'ancienne série) et l'assiduité (comportement, retards, absences) est
     * rattachée aux trimestres correspondants de la nouvelle série.
     *
     * @return array{notes_reportees: int, notes_ignorees: int, ancienne_classe: string, nouvelle_classe: string}
     */
    public function changerSerie(Eleve $eleve, Classe $ancienneClasse, Classe $nouvelleClasse, bool $migrerNotes): array
    {
        $ancienneClasse->loadMissing('promotion.trimestres');
        $nouvelleClasse->loadMissing('promotion.trimestres', 'promotion.matieres');

        $anciennePromotion = $ancienneClasse->promotion;
        $nouvellePromotion = $nouvelleClasse->promotion;

        if (
            $anciennePromotion->id === $nouvellePromotion->id
            || $anciennePromotion->annee_scolaire_id !== $nouvellePromotion->annee_scolaire_id
            || $anciennePromotion->cycle_id !== $nouvellePromotion->cycle_id
            || $anciennePromotion->nom !== $nouvellePromotion->nom
        ) {
            throw new InvalidArgumentException('La nouvelle classe doit être du même niveau, d\'une autre série, dans le même cycle et la même année scolaire.');
        }

        // Correspondance des trimestres par position
        $anciensTrimestres = $anciennePromotion->trimestres->sortBy('id')->values();
        $nouveauxTrimestres = $nouvellePromotion->trimestres->sortBy('id')->values();
        $correspondance = [];
        foreach ($anciensTrimestres as $index => $trimestre) {
            if (isset($nouveauxTrimestres[$index])) {
                $correspondance[$trimestre->id] = $nouveauxTrimestres[$index]->id;
            }
        }

        $matieresCibles = $nouvellePromotion->matieres->pluck('id')->all();

        return DB::transaction(function () use ($eleve, $ancienneClasse, $nouvelleClasse, $migrerNotes, $correspondance, $matieresCibles) {
            $notesReportees = 0;
            $notesIgnorees = 0;

            if ($migrerNotes) {
                $notes = Note::where('eleve_id', $eleve->id)
                    ->whereIn('trimestre_id', array_keys($correspondance))
                    ->with(['evaluation.cours.matiere', 'evaluation.source.cours.matiere'])
                    ->get();

                // Une note déjà reportée suite à un changement de classe et sa note
                // d'origine représentent le même devoir : on ne migre que la copie la
                // plus récente pour ne pas dupliquer (les deux remontent de toute façon
                // à la même note racine).
                $idsSources = $notes->pluck('note_source_id')->filter()->unique();
                $notes = $notes->reject(fn ($note) => $idsSources->contains($note->id));

                foreach ($notes as $note) {
                    $evaluation = $note->evaluation;
                    $racine = $evaluation->evaluation_source_id ? $evaluation->source : $evaluation;

                    if (!in_array($racine->cours->matiere_id, $matieresCibles)) {
                        $notesIgnorees++;
                        continue;
                    }

                    if ($this->reporterNote($note, $ancienneClasse, $nouvelleClasse, $correspondance[$note->trimestre_id])) {
                        $notesReportees++;
                    }
                }
            }

            // L'assiduité suit l'élève sur les trimestres correspondants
            foreach ($correspondance as $ancienTrimestreId => $nouveauTrimestreId) {
                $existeDeja = Assiduite::where('eleve_id', $eleve->id)
                    ->where('trimestre_id', $nouveauTrimestreId)
                    ->exists();

                if ($existeDeja) {
                    continue;
                }

                $assiduite = Assiduite::where('eleve_id', $eleve->id)
                    ->where('trimestre_id', $ancienTrimestreId)
                    ->first();

                if ($assiduite) {
                    $assiduite->update(['trimestre_id' => $nouveauTrimestreId]);
                } else {
                    Assiduite::create(['eleve_id' => $eleve->id, 'trimestre_id' => $nouveauTrimestreId]);
                }
            }

            $eleve->classes()->detach($ancienneClasse->id);
            $eleve->classes()->attach($nouvelleClasse->id);

            return [
                'notes_reportees' => $notesReportees,
                'notes_ignorees' => $notesIgnorees,
                'ancienne_classe' => $ancienneClasse->nom,
                'nouvelle_classe' => $nouvelleClasse->nom,
            ];
        });
    }

    /**
     * Reporte une note vers le cours de même matière de la classe cible, sur le
     * trimestre donné. Retourne true si une nouvelle note a été créée.
     */
    private function reporterNote(Note $note, Classe $ancienneClasse, Classe $nouvelleClasse, int $trimestreId): bool
    {
        $evaluation = $note->evaluation;

        // On remonte toujours à l'évaluation d'origine véritable, jamais
        // à un clone intermédiaire : un aller-retour A -> B -> A ne doit
        // pas créer une évaluation supplémentaire en plus de l'originale.
        $racine = $evaluation->evaluation_source_id ? $evaluation->source : $evaluation;

        if ($racine->cours->classe_id === $nouvelleClasse->id) {
            return false;
        }

        $coursCible = Cours::firstOrCreate(
            ['classe_id' => $nouvelleClasse->id, 'matiere_id' => $racine->cours->matiere_id],
            ['nom' => $racine->cours->matiere->intitule . ' ' . $nouvelleClasse->nom]
        );

        // Évaluation déjà donnée par la nouvelle classe le même jour, avec le
        // même barème : c'est très probablement le même devoir/composition.
        $evaluationCible = Evaluation::where('cours_id', $coursCible->id)
            ->where('type', $racine->type)
            ->where('date', $racine->date)
            ->where('note_maximale', $racine->note_maximale)
            ->first();

        if (!$evaluationCible) {
            $evaluationCible = Evaluation::create([
                'intitule' => str_replace($ancienneClasse->nom, $nouvelleClasse->nom, $racine->intitule),
                'type' => $racine->type,
                'date' => $racine->date,
                'note_maximale' => $racine->note_maximale,
                'cours_id' => $coursCible->id,
                'evaluation_source_id' => $racine->id,
            ]);
        }

        // On pointe toujours vers la note d'origine véritable (jamais vers une copie
        // intermédiaire) : la moyenne (calculée par matière/trimestre à travers tous
        // les cours) exclut ensuite toute note référencée comme source par une autre,
        // pour ne pas compter deux fois le même devoir/composition.
        $racineNoteId = $note->note_source_id ?? $note->id;

        $noteReportee = Note::firstOrCreate(
            ['evaluation_id' => $evaluationCible->id, 'eleve_id' => $note->eleve_id],
            ['valeur' => $note->valeur, 'trimestre_id' => $trimestreId, 'note_source_id' => $racineNoteId]
        );

        return $noteReportee->wasRecentlyCreated;
    }
}
