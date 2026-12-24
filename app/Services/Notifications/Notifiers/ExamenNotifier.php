<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\Eleve;
use App\Models\SessionExamen;
use App\Models\User;
use App\Notifications\AlerteNotification as A;

/**
 * Catalogue H : examens officiels.
 */
class ExamenNotifier extends Notifier
{
    /** H1 : session d'examen créée. */
    public function sessionCreee(SessionExamen $session): void
    {
        $this->proteger(function () use ($session) {
            $session->loadMissing('examenOfficiel.cycle', 'anneeScolaire');
            $examen = $session->examenOfficiel;
            $periode = $this->periode($session);

            $this->envoyer($this->dest->parRole(['directeur', 'secretaire'], $examen->cycle), A::make(
                'examen.session_creee', 'examens',
                "Session d'examen programmée — {$examen->nom}",
                "La session {$examen->nom} {$session->anneeScolaire?->annee} a été créée{$periode}.",
                route('sessions.show', $session),
                'primary',
                'fa-award'
            ));

            $this->envoyer($this->elevesConcernes($session), A::make(
                'examen.session_eleve', 'examens',
                "Examen officiel : {$examen->nom}",
                "La session {$examen->nom} {$session->anneeScolaire?->annee} est programmée{$periode}.",
                route('espace-eleve.index'),
                'primary',
                'fa-award'
            ));
        });
    }

    /** H1 : dates ou statut d'une session modifiés. */
    public function sessionModifiee(SessionExamen $session, array $avant): void
    {
        $this->proteger(function () use ($session, $avant) {
            $session->loadMissing('examenOfficiel.cycle', 'anneeScolaire');
            $examen = $session->examenOfficiel;

            $datesChangees = ($avant['date_debut'] ?? null) !== $session->date_debut?->toDateString()
                || ($avant['date_fin'] ?? null) !== $session->date_fin?->toDateString();
            $statutChange = ($avant['statut'] ?? null) !== $session->statut;

            if (!$datesChangees && !$statutChange) {
                return;
            }

            $statuts = ['programme' => 'programmée', 'en_cours' => 'en cours', 'termine' => 'terminée'];
            $details = [];
            if ($datesChangees) {
                $details[] = 'nouvelles dates' . ($this->periode($session) ?: ' : à préciser');
            }
            if ($statutChange) {
                $details[] = 'session ' . ($statuts[$session->statut] ?? $session->statut);
            }
            $message = "{$examen->nom} {$session->anneeScolaire?->annee} : " . implode(', ', $details) . '.';

            $this->envoyer($this->dest->parRole(['directeur', 'secretaire'], $examen->cycle), A::make(
                'examen.session_modifiee', 'examens',
                "Session d'examen mise à jour",
                $message,
                route('sessions.show', $session),
                'info',
                'fa-award'
            ));

            $this->envoyer($this->elevesConcernes($session), A::make(
                'examen.session_modifiee_eleve', 'examens',
                "Examen officiel mis à jour",
                $message,
                route('espace-eleve.index'),
                $datesChangees ? 'warning' : 'info',
                'fa-award'
            ));
        });
    }

    /** H2 : élèves inscrits à un examen. */
    public function inscriptions(SessionExamen $session, array $eleveIds): void
    {
        if (!$eleveIds) {
            return;
        }

        $this->proteger(function () use ($session, $eleveIds) {
            $session->loadMissing('examenOfficiel', 'anneeScolaire');

            $this->envoyer(User::whereIn('id', Eleve::whereIn('id', $eleveIds)->whereNotNull('user_id')->select('user_id')), A::make(
                'examen.inscription', 'examens',
                'Inscription à un examen officiel',
                "Vous êtes inscrit(e) à l'examen {$session->examenOfficiel->nom} {$session->anneeScolaire?->annee}{$this->periode($session)}.",
                route('espace-eleve.index'),
                'success',
                'fa-id-card'
            ));

            foreach (Eleve::whereIn('id', $eleveIds)->whereHas('parents')->get() as $eleve) {
                $this->envoyerAuxParents($eleve, 'examen.inscription', 'examens',
                    'Inscription à un examen officiel',
                    "Inscrit(e) à l'examen {$session->examenOfficiel->nom} {$session->anneeScolaire?->annee}{$this->periode($session)}.",
                    'enfant', 'success', 'fa-id-card');
            }
        });
    }

    /** H3 : rappel aux inscrits, examen dans 7 jours (cron). */
    public function rappelExamen(SessionExamen $session): int
    {
        $total = 0;

        $this->proteger(function () use ($session, &$total) {
            $session->loadMissing('examenOfficiel');

            $total = $this->envoyer($this->inscrits($session), A::make(
                'examen.rappel', 'examens',
                'Examen dans une semaine',
                "L'examen {$session->examenOfficiel->nom} commence le {$this->date($session->date_debut)}. Bon courage !",
                route('espace-eleve.index'),
                'warning',
                'fa-hourglass-half'
            )->cle("rappel-examen:{$session->id}:{$session->date_debut?->toDateString()}"), false);

            $inscritsAvecParents = Eleve::whereHas('inscriptionsExamen', fn ($q) => $q->where('session_examen_id', $session->id))
                ->whereHas('parents')
                ->get();
            foreach ($inscritsAvecParents as $eleve) {
                $total += $this->envoyerAuxParents($eleve, 'examen.rappel', 'examens',
                    'Examen dans une semaine',
                    "L'examen {$session->examenOfficiel->nom} commence le {$this->date($session->date_debut)}.",
                    'enfant', 'warning', 'fa-hourglass-half',
                    "rappel-examen:{$session->id}:{$session->date_debut?->toDateString()}:eleve-{$eleve->id}");
            }
        });

        return $total;
    }

    /**
     * H4 : résultats publiés.
     *
     * @param  array<int, string>  $statutsAvant  inscription_id => statut avant saisie
     */
    public function resultats(SessionExamen $session, array $statutsAvant): void
    {
        $this->proteger(function () use ($session, $statutsAvant) {
            $session->loadMissing('examenOfficiel.cycle', 'anneeScolaire');
            $inscriptions = $session->inscriptions()->with('eleve')->whereIn('id', array_keys($statutsAvant))->get();
            $nom = $session->examenOfficiel->nom;
            $nouveaux = 0;

            foreach ($inscriptions as $inscription) {
                if (!in_array($inscription->statut, ['admis', 'ajourne'], true) || $statutsAvant[$inscription->id] === $inscription->statut) {
                    continue;
                }
                $nouveaux++;

                $admis = $inscription->statut === 'admis';
                $moyenne = $inscription->moyenne_obtenue !== null ? ' Moyenne : ' . rtrim(rtrim(number_format((float) $inscription->moyenne_obtenue, 2, ',', ''), '0'), ',') . '/20.' : '';
                $mention = $admis && $inscription->mention ? " Mention : {$inscription->mention}." : '';

                $this->envoyer($inscription->eleve?->user_id, A::make(
                    'examen.resultat', 'examens',
                    $admis ? "Admis(e) au {$nom} !" : "Résultat du {$nom}",
                    ($admis ? "Félicitations, vous êtes admis(e) au {$nom}." : "Vous êtes ajourné(e) au {$nom}.") . $moyenne . $mention,
                    route('espace-eleve.index'),
                    $admis ? 'success' : 'danger',
                    'fa-award'
                ));

                if ($inscription->eleve) {
                    $this->envoyerAuxParents($inscription->eleve, 'examen.resultat', 'examens',
                        $admis ? "Admis(e) au {$nom} !" : "Résultat du {$nom}",
                        ($admis ? "Admis(e) au {$nom}. Félicitations !" : "Ajourné(e) au {$nom}.") . $moyenne . $mention,
                        'enfant', $admis ? 'success' : 'danger', 'fa-award');
                }
            }

            if ($nouveaux === 0) {
                return;
            }

            $toutes = $session->inscriptions()->get();
            $this->envoyer($this->dest->parRole('directeur', $session->examenOfficiel->cycle), A::make(
                'examen.resultats_resume', 'examens',
                "Résultats saisis — {$nom}",
                "{$nom} {$session->anneeScolaire?->annee} : {$toutes->where('statut', 'admis')->count()} admis, "
                    . "{$toutes->where('statut', 'ajourne')->count()} ajourné(s) sur {$toutes->count()} inscrit(s).",
                route('resultats.liste', $session),
                'info',
                'fa-chart-bar'
            )->cle("resultats-resume:{$session->id}:" . now()->format('Y-m-d-H')));
        });
    }

    /**
     * Élèves concernés par une session : les inscrits, ou à défaut les élèves du niveau
     * requis par l'examen dans son cycle pour l'année de la session.
     */
    private function elevesConcernes(SessionExamen $session)
    {
        if ($session->inscriptions()->exists()) {
            return $this->inscrits($session);
        }

        $examen = $session->examenOfficiel;

        return $this->dest->elevesDuCycle($examen->cycle_id, $session->anneeScolaire, $examen->niveau_requis);
    }

    private function inscrits(SessionExamen $session)
    {
        return User::whereIn('id', Eleve::whereNotNull('user_id')
            ->whereHas('inscriptionsExamen', fn ($q) => $q->where('session_examen_id', $session->id))
            ->select('user_id'));
    }

    private function periode(SessionExamen $session): string
    {
        if ($session->date_debut && $session->date_fin && !$session->date_debut->equalTo($session->date_fin)) {
            return " du {$this->date($session->date_debut)} au {$this->date($session->date_fin)}";
        }

        return $session->date_debut ? " le {$this->date($session->date_debut)}" : '';
    }
}
