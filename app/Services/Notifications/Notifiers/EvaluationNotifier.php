<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\User;
use App\Notifications\AlerteNotification as A;
use Illuminate\Support\Carbon;

/**
 * Catalogue B : évaluations et notes.
 *
 * Les notes sont créées à 0 avec l'évaluation (colonne non nullable) : une note à 0
 * est donc considérée comme "non renseignée" pour les relances.
 */
class EvaluationNotifier extends Notifier
{
    /** Nombre de notes encore à 0 (non renseignées) dans l'évaluation. */
    public static function notesManquantes(Evaluation $evaluation): int
    {
        return $evaluation->notes()->where('valeur', 0)->count();
    }

    /** B1 / B2 : évaluation créée (avec, le cas échéant, des notes déjà saisies). */
    public function creee(Evaluation $evaluation): void
    {
        $this->proteger(function () use ($evaluation) {
            $evaluation->loadMissing('cours.matiere', 'cours.classe', 'cours.professeur', 'notes.eleve');
            $cours = $evaluation->cours;
            $matiere = $cours->matiere->intitule ?? 'Cours';
            $type = $this->libelleType($evaluation->type);
            $date = Carbon::parse($evaluation->date);

            $notesSaisies = $evaluation->notes->filter(fn ($n) => (float) $n->valeur > 0);

            if ($notesSaisies->isNotEmpty()) {
                // Notes saisies dès la création : chaque élève noté reçoit sa note
                foreach ($notesSaisies as $note) {
                    $this->notifierNote($evaluation, $note->eleve, $note->valeur);
                }
            } else {
                $this->envoyer($this->dest->elevesDeClasse($cours->classe_id), A::make(
                    'evaluation.programmee', 'notes',
                    ucfirst($type) . ' programmé' . ($evaluation->type === 'composition' || $evaluation->type === 'interrogation' ? 'e' : ''),
                    "{$matiere} : {$type} " . ($date->isFuture() || $date->isToday() ? "prévu le {$this->date($date)}" : "du {$this->date($date)}") . " (sur {$evaluation->note_maximale}).",
                    route('espace-eleve.notes'),
                    'info'
                ));
            }

            // B1 : un devoir/composition est créé par le secrétariat : le professeur doit saisir les notes
            if (in_array($evaluation->type, ['devoir', 'composition'], true) && $cours->professeur?->user_id) {
                $this->envoyer($cours->professeur->user_id, A::make(
                    'evaluation.notes_a_saisir', 'notes',
                    ucfirst($type) . ' créé' . ($evaluation->type === 'composition' ? 'e' : '') . ' dans votre cours',
                    "{$this->libelleCours($cours)} : {$type} du {$this->date($date)}. Pensez à saisir les notes.",
                    $this->urlEvaluation($evaluation),
                    'primary'
                ));
            }
        });
    }

    /**
     * B3 + B4 : notes mises à jour.
     *
     * @param  array<int, float>  $anciennesValeurs  note_id => valeur avant mise à jour
     */
    public function notesModifiees(Evaluation $evaluation, array $anciennesValeurs): void
    {
        $this->proteger(function () use ($evaluation, $anciennesValeurs) {
            $evaluation->load('cours.matiere', 'cours.classe.promotion.cycle', 'notes.eleve');

            // B3 : chaque élève dont la note a changé
            foreach ($evaluation->notes as $note) {
                if (!array_key_exists($note->id, $anciennesValeurs)) {
                    continue;
                }
                if ((float) $anciennesValeurs[$note->id] !== (float) $note->valeur) {
                    $this->notifierNote($evaluation, $note->eleve, $note->valeur, (float) $anciennesValeurs[$note->id] > 0);
                }
            }

            // B4 : devoir/composition dont les notes viennent d'être saisies (toutes étaient à 0, plus aucune ne l'est)
            $etaitVide = collect($anciennesValeurs)->every(fn ($v) => (float) $v === 0.0);
            $estComplet = $evaluation->notes->every(fn ($n) => (float) $n->valeur > 0);

            if ($etaitVide && $estComplet && in_array($evaluation->type, ['devoir', 'composition'], true)) {
                $cycle = $evaluation->cours->classe->promotion->cycle ?? null;
                $this->envoyer($this->dest->parRole('secretaire', $cycle), A::make(
                    'evaluation.notes_completes', 'notes',
                    'Notes saisies',
                    "{$this->libelleCours($evaluation->cours)} : toutes les notes du {$this->libelleType($evaluation->type)} du "
                        . $this->date(Carbon::parse($evaluation->date)) . ' ont été saisies par ' . (auth()->user()?->nomComplet() ?? 'le professeur') . '.',
                    $this->urlEvaluation($evaluation),
                    'success'
                ));
            }
        });
    }

    /** B5 : rappel aux élèves, évaluation dans 2 jours (cron). */
    public function rappelEvaluation(Evaluation $evaluation): int
    {
        $total = 0;

        $this->proteger(function () use ($evaluation, &$total) {
            $evaluation->loadMissing('cours.matiere');
            $date = Carbon::parse($evaluation->date);

            $total = $this->envoyer($this->dest->elevesDeClasse($evaluation->cours->classe_id), A::make(
                'evaluation.rappel', 'notes',
                ucfirst($this->libelleType($evaluation->type)) . ' bientôt',
                ($evaluation->cours->matiere->intitule ?? 'Cours') . " : {$this->libelleType($evaluation->type)} le {$this->date($date)}. Bonnes révisions !",
                route('espace-eleve.notes'),
                'warning',
                'fa-calendar-check'
            )->cle("rappel-evaluation:{$evaluation->id}:{$date->toDateString()}"), false);
        });

        return $total;
    }

    /**
     * B6 : notes non saisies plusieurs jours après l'évaluation (cron).
     * $niveau = 'professeur' (J+7) ou 'secretaire' (J+14, escalade).
     */
    public function rappelNotesNonSaisies(Evaluation $evaluation, string $niveau): int
    {
        $total = 0;

        $this->proteger(function () use ($evaluation, $niveau, &$total) {
            $evaluation->loadMissing('cours.matiere', 'cours.classe.promotion.cycle', 'cours.professeur.user');
            $manquantes = self::notesManquantes($evaluation);
            $date = $this->date(Carbon::parse($evaluation->date));

            if ($niveau === 'professeur') {
                $destinataires = $this->dest->professeurDuCours($evaluation->cours);
                $message = "{$this->libelleCours($evaluation->cours)} : les notes du {$this->libelleType($evaluation->type)} du {$date} ne sont pas encore saisies ({$manquantes} manquante(s)).";
            } else {
                $destinataires = $this->dest->parRole('secretaire', $evaluation->cours->classe->promotion->cycle ?? null);
                $prof = $evaluation->cours->professeur?->user?->nomComplet() ?? 'le professeur';
                $message = "{$this->libelleCours($evaluation->cours)} : les notes du {$this->libelleType($evaluation->type)} du {$date} ne sont toujours pas saisies par {$prof}.";
            }

            $total = $this->envoyer($destinataires, A::make(
                'evaluation.rappel_notes', 'notes',
                'Notes à saisir',
                $message,
                $this->urlEvaluation($evaluation),
                'warning',
                'fa-exclamation-circle'
            )->cle("rappel-notes:{$evaluation->id}:{$niveau}"), false);
        });

        return $total;
    }

    /**
     * B7 : relance manuelle du professeur par le secrétaire (une par évaluation et par jour).
     * Retourne true si la relance a été envoyée.
     */
    public function relance(Evaluation $evaluation, User $secretaire): bool
    {
        $envoyees = 0;

        $this->proteger(function () use ($evaluation, $secretaire, &$envoyees) {
            $evaluation->loadMissing('cours.matiere', 'cours.classe', 'cours.professeur');
            $manquantes = self::notesManquantes($evaluation);
            $date = $this->date(Carbon::parse($evaluation->date));

            $envoyees = $this->envoyer($this->dest->professeurDuCours($evaluation->cours), A::make(
                'evaluation.relance', 'notes',
                'Relance : notes à renseigner',
                "{$secretaire->nomComplet()} vous demande de renseigner les notes du {$this->libelleType($evaluation->type)} du {$date} en "
                    . "{$this->libelleCours($evaluation->cours)} ({$manquantes} note(s) manquante(s)).",
                $this->urlEvaluation($evaluation),
                'danger',
                'fa-bullhorn'
            )->cle("relance-notes:{$evaluation->id}:" . today()->toDateString()));
        });

        return $envoyees > 0;
    }

    private function notifierNote(Evaluation $evaluation, ?Eleve $eleve, $valeur, bool $modification = false): void
    {
        if (!$eleve) {
            return;
        }

        $valeur = rtrim(rtrim(number_format((float) $valeur, 2, ',', ''), '0'), ',');
        $titre = $modification ? 'Note modifiée' : 'Nouvelle note';
        $message = ($evaluation->cours->matiere->intitule ?? 'Cours') . " — {$this->libelleType($evaluation->type)} du "
            . $this->date(Carbon::parse($evaluation->date)) . " : {$valeur}/{$evaluation->note_maximale}.";

        if ($eleve->user_id) {
            $this->envoyer($eleve->user_id, A::make(
                'evaluation.note_saisie', 'notes',
                $titre,
                $message,
                route('espace-eleve.notes'),
                'success',
                'fa-star'
            ));
        }

        $this->envoyerAuxParents($eleve, 'evaluation.note_saisie', 'notes', $titre, $message, 'notes', 'success', 'fa-star');
    }

    private function libelleType(?string $type): string
    {
        return match ($type) {
            'devoir' => 'devoir',
            'composition' => 'composition',
            'interrogation' => 'interrogation',
            default => 'évaluation',
        };
    }

    private function urlEvaluation(Evaluation $evaluation): string
    {
        $evaluation->loadMissing('cours.classe', 'notes');

        return route('evaluation.show', [
            'evaluation' => $evaluation,
            'trimestre' => $evaluation->notes->first()?->trimestre_id ?? 0,
            'promotion' => $evaluation->cours->classe->promotion_id ?? 0,
        ]);
    }
}
