<?php

namespace App\Notifications;

use App\Models\User;

/**
 * Catalogue des types de notification que l'utilisateur peut activer ou désactiver
 * dans ses paramètres. Chaque code correspond au "code" d'une AlerteNotification
 * (colonne type de la table notifications) ; les versions destinées aux parents
 * portent le suffixe "_parent" (voir Notifier::envoyerAuxParents).
 *
 * "audiences" liste les familles de rôle qui peuvent recevoir le type : seuls ces
 * comptes le voient dans leurs préférences.
 * - tous : n'importe quel compte
 * - personnel : tout compte du personnel (professeur, direction, secrétariat, comptabilité, surveillance)
 *
 * Tout nouveau code envoyé par un notifier doit être ajouté ici pour être paramétrable
 * (un code absent du catalogue est toujours envoyé).
 */
class CatalogueNotifications
{
    /** Catégories dont les notifications ne peuvent pas être désactivées (sécurité du compte). */
    public const CATEGORIES_VERROUILLEES = ['compte'];

    public const TYPES = [
        // Devoirs
        'devoir.nouveau' => ['categorie' => 'devoirs', 'label' => 'Nouveau devoir de maison', 'description' => 'Un devoir est publié pour votre classe.', 'audiences' => ['eleve']],
        'devoir.modifie' => ['categorie' => 'devoirs', 'label' => 'Devoir modifié', 'description' => 'Un devoir ou sa date de rendu change.', 'audiences' => ['eleve']],
        'devoir.supprime' => ['categorie' => 'devoirs', 'label' => 'Devoir annulé', 'description' => 'Un devoir est retiré.', 'audiences' => ['eleve']],
        'devoir.rappel' => ['categorie' => 'devoirs', 'label' => 'Rappel de rendu', 'description' => 'La veille et le jour de la date limite.', 'audiences' => ['eleve']],
        'devoir.nouveau_parent' => ['categorie' => 'devoirs', 'label' => 'Nouveau devoir de maison', 'description' => 'Un devoir est publié pour la classe de votre enfant.', 'audiences' => ['parent']],
        'devoir.modifie_parent' => ['categorie' => 'devoirs', 'label' => 'Devoir modifié', 'description' => 'Un devoir de votre enfant ou sa date de rendu change.', 'audiences' => ['parent']],
        'devoir.supprime_parent' => ['categorie' => 'devoirs', 'label' => 'Devoir annulé', 'description' => 'Un devoir de votre enfant est retiré.', 'audiences' => ['parent']],
        'devoir.rappel_parent' => ['categorie' => 'devoirs', 'label' => 'Rappel de rendu', 'description' => 'La veille et le jour de la date limite.', 'audiences' => ['parent']],
        'devoir.publie_par_tiers' => ['categorie' => 'devoirs', 'label' => 'Devoir publié dans votre cours', 'description' => 'Le secrétariat publie un devoir dans l\'un de vos cours.', 'audiences' => ['professeur']],

        // Évaluations et notes
        'evaluation.programmee' => ['categorie' => 'notes', 'label' => 'Évaluation programmée', 'description' => 'Une évaluation est prévue pour votre classe.', 'audiences' => ['eleve']],
        'evaluation.rappel' => ['categorie' => 'notes', 'label' => 'Rappel d\'évaluation', 'description' => 'Rappel avant une évaluation à venir.', 'audiences' => ['eleve']],
        'evaluation.note_saisie' => ['categorie' => 'notes', 'label' => 'Nouvelle note', 'description' => 'Une note vient d\'être saisie.', 'audiences' => ['eleve']],
        'evaluation.note_saisie_parent' => ['categorie' => 'notes', 'label' => 'Nouvelle note', 'description' => 'Une note de votre enfant vient d\'être saisie.', 'audiences' => ['parent']],
        'evaluation.notes_a_saisir' => ['categorie' => 'notes', 'label' => 'Notes à saisir', 'description' => 'Une évaluation de l\'un de vos cours attend ses notes.', 'audiences' => ['professeur']],
        'evaluation.relance' => ['categorie' => 'notes', 'label' => 'Relance de saisie', 'description' => 'Le secrétariat vous relance pour une saisie de notes.', 'audiences' => ['professeur']],
        'evaluation.rappel_notes' => ['categorie' => 'notes', 'label' => 'Notes non saisies', 'description' => 'Rappel automatique quand des notes tardent à être saisies.', 'audiences' => ['professeur', 'secretaire']],
        'evaluation.notes_completes' => ['categorie' => 'notes', 'label' => 'Notes saisies', 'description' => 'Toutes les notes d\'une évaluation sont saisies.', 'audiences' => ['secretaire']],

        // Assiduité
        'assiduite.absence' => ['categorie' => 'assiduite', 'label' => 'Absence enregistrée', 'description' => 'Une absence est enregistrée à votre nom.', 'audiences' => ['eleve']],
        'assiduite.retard' => ['categorie' => 'assiduite', 'label' => 'Retard enregistré', 'description' => 'Un retard est enregistré à votre nom.', 'audiences' => ['eleve']],
        'assiduite.sanction' => ['categorie' => 'assiduite', 'label' => 'Sanction disciplinaire', 'description' => 'Une sanction vous est attribuée.', 'audiences' => ['eleve']],
        'assiduite.seuil' => ['categorie' => 'assiduite', 'label' => 'Seuil d\'absences dépassé', 'description' => 'Votre cumul d\'absences dépasse le seuil fixé par l\'établissement.', 'audiences' => ['eleve']],
        'assiduite.absence_parent' => ['categorie' => 'assiduite', 'label' => 'Absence enregistrée', 'description' => 'Votre enfant est noté absent.', 'audiences' => ['parent']],
        'assiduite.retard_parent' => ['categorie' => 'assiduite', 'label' => 'Retard enregistré', 'description' => 'Votre enfant est noté en retard.', 'audiences' => ['parent']],
        'assiduite.sanction_parent' => ['categorie' => 'assiduite', 'label' => 'Sanction disciplinaire', 'description' => 'Une sanction est attribuée à votre enfant.', 'audiences' => ['parent']],
        'assiduite.seuil_parent' => ['categorie' => 'assiduite', 'label' => 'Seuil d\'absences dépassé', 'description' => 'Le cumul d\'absences de votre enfant dépasse le seuil.', 'audiences' => ['parent']],
        'assiduite.sanction_direction' => ['categorie' => 'assiduite', 'label' => 'Sanction attribuée', 'description' => 'Une sanction est attribuée à un élève de votre cycle.', 'audiences' => ['directeur']],
        'assiduite.seuil_direction' => ['categorie' => 'assiduite', 'label' => 'Seuil d\'absences dépassé (élève)', 'description' => 'Un élève de votre cycle dépasse le seuil d\'absences.', 'audiences' => ['directeur', 'surveillant']],
        'pointage.en_attente' => ['categorie' => 'assiduite', 'label' => 'Pointage à valider', 'description' => 'Un professeur a saisi un pointage à valider.', 'audiences' => ['comptable', 'secretaire']],
        'pointage.rappel' => ['categorie' => 'assiduite', 'label' => 'Rappel de pointages en attente', 'description' => 'Des pointages attendent toujours votre validation.', 'audiences' => ['comptable', 'secretaire']],
        'pointage.valide' => ['categorie' => 'assiduite', 'label' => 'Pointage validé', 'description' => 'Votre pointage a été validé.', 'audiences' => ['professeur']],

        // Frais scolaires
        'frais.paiement' => ['categorie' => 'frais', 'label' => 'Paiement enregistré', 'description' => 'Un paiement de frais scolaires est enregistré.', 'audiences' => ['eleve']],
        'frais.recu_annule' => ['categorie' => 'frais', 'label' => 'Reçu annulé', 'description' => 'Un reçu de paiement est annulé.', 'audiences' => ['eleve']],
        'frais.bulletins_disponibles' => ['categorie' => 'frais', 'label' => 'Bulletins débloqués', 'description' => 'Les frais sont réglés : les bulletins sont disponibles.', 'audiences' => ['eleve']],
        'frais.echeancier' => ['categorie' => 'frais', 'label' => 'Échéancier publié', 'description' => 'Le calendrier des frais de l\'année est publié.', 'audiences' => ['eleve']],
        'frais.rappel_echeance' => ['categorie' => 'frais', 'label' => 'Échéance proche', 'description' => 'Rappel avant une échéance de paiement.', 'audiences' => ['eleve']],
        'frais.retard' => ['categorie' => 'frais', 'label' => 'Paiement en retard', 'description' => 'Une échéance est dépassée.', 'audiences' => ['eleve']],
        'frais.paiement_parent' => ['categorie' => 'frais', 'label' => 'Paiement enregistré', 'description' => 'Un paiement pour votre enfant est enregistré.', 'audiences' => ['parent']],
        'frais.recu_annule_parent' => ['categorie' => 'frais', 'label' => 'Reçu annulé', 'description' => 'Un reçu de paiement de votre enfant est annulé.', 'audiences' => ['parent']],
        'frais.bulletins_disponibles_parent' => ['categorie' => 'frais', 'label' => 'Bulletins débloqués', 'description' => 'Les bulletins de votre enfant sont disponibles.', 'audiences' => ['parent']],
        'frais.rappel_echeance_parent' => ['categorie' => 'frais', 'label' => 'Échéance proche', 'description' => 'Rappel avant une échéance de paiement.', 'audiences' => ['parent']],
        'frais.retard_parent' => ['categorie' => 'frais', 'label' => 'Paiement en retard', 'description' => 'Une échéance de votre enfant est dépassée.', 'audiences' => ['parent']],
        'frais.recu_annule_controle' => ['categorie' => 'frais', 'label' => 'Reçu annulé (contrôle)', 'description' => 'Un reçu est annulé par la comptabilité.', 'audiences' => ['comptable', 'directeur']],
        'frais.recap_retards' => ['categorie' => 'frais', 'label' => 'Récapitulatif des retards', 'description' => 'Synthèse périodique des paiements en retard.', 'audiences' => ['comptable', 'directeur']],

        // Salaires
        'salaire.paiement' => ['categorie' => 'salaires', 'label' => 'Salaire versé', 'description' => 'Votre salaire a été payé.', 'audiences' => ['personnel']],
        'salaire.paiement_annule' => ['categorie' => 'salaires', 'label' => 'Paiement de salaire annulé', 'description' => 'Un paiement de votre salaire est annulé.', 'audiences' => ['personnel']],
        'salaire.modifie' => ['categorie' => 'salaires', 'label' => 'Salaire modifié', 'description' => 'Votre rémunération est mise à jour.', 'audiences' => ['personnel']],
        'salaire.attestation' => ['categorie' => 'salaires', 'label' => 'Attestation d\'emploi délivrée', 'description' => 'Un membre du personnel génère une attestation d\'emploi.', 'audiences' => ['directeur', 'secretaire']],
        'salaire.rappel' => ['categorie' => 'salaires', 'label' => 'Salaires à régler', 'description' => 'Rappel mensuel des salaires non payés.', 'audiences' => ['comptable']],

        // Emploi du temps
        'edt.cree' => ['categorie' => 'edt', 'label' => 'Emploi du temps publié', 'description' => 'L\'emploi du temps d\'une classe est publié.', 'audiences' => ['eleve', 'professeur']],
        'edt.modifie' => ['categorie' => 'edt', 'label' => 'Emploi du temps modifié', 'description' => 'Un créneau change.', 'audiences' => ['eleve', 'professeur']],
        'cours.changement_professeur' => ['categorie' => 'edt', 'label' => 'Changement de professeur', 'description' => 'Un cours de votre classe change de professeur.', 'audiences' => ['eleve']],
        'cours.attribue' => ['categorie' => 'edt', 'label' => 'Cours attribué', 'description' => 'Un nouveau cours vous est confié.', 'audiences' => ['professeur']],
        'cours.retire' => ['categorie' => 'edt', 'label' => 'Cours retiré', 'description' => 'Un cours ne vous est plus attribué.', 'audiences' => ['professeur']],

        // Année scolaire
        'annee.activee' => ['categorie' => 'annee', 'label' => 'Nouvelle année scolaire', 'description' => 'L\'année scolaire en cours change.', 'audiences' => ['tous']],
        'annee.periode' => ['categorie' => 'annee', 'label' => 'Découpage de l\'année modifié', 'description' => 'Un niveau passe en trimestres ou en semestres.', 'audiences' => ['directeur', 'secretaire', 'professeur']],
        'annee.generee' => ['categorie' => 'annee', 'label' => 'Année suivante générée', 'description' => 'La nouvelle année scolaire est préparée.', 'audiences' => ['admin', 'directeur']],
        'annee.rappel_activation' => ['categorie' => 'annee', 'label' => 'Année à activer', 'description' => 'Rappel : l\'année générée n\'est pas encore activée.', 'audiences' => ['admin', 'directeur']],
        'passage.resume' => ['categorie' => 'annee', 'label' => 'Bilan du passage', 'description' => 'Résumé des décisions de passage d\'une classe.', 'audiences' => ['directeur']],
        'passage.decision' => ['categorie' => 'annee', 'label' => 'Décision de fin d\'année', 'description' => 'Passage, redoublement ou fin de scolarité.', 'audiences' => ['eleve']],
        'passage.decision_parent' => ['categorie' => 'annee', 'label' => 'Décision de fin d\'année', 'description' => 'Décision de passage de votre enfant.', 'audiences' => ['parent']],

        // Examens
        'examen.session_eleve' => ['categorie' => 'examens', 'label' => 'Session d\'examen annoncée', 'description' => 'Une session d\'examen vous concerne.', 'audiences' => ['eleve']],
        'examen.session_modifiee_eleve' => ['categorie' => 'examens', 'label' => 'Session d\'examen modifiée', 'description' => 'Les dates ou le lieu d\'un examen changent.', 'audiences' => ['eleve']],
        'examen.inscription' => ['categorie' => 'examens', 'label' => 'Inscription à un examen', 'description' => 'Vous êtes inscrit à un examen.', 'audiences' => ['eleve']],
        'examen.rappel' => ['categorie' => 'examens', 'label' => 'Rappel d\'examen', 'description' => 'Rappel avant le début d\'un examen.', 'audiences' => ['eleve']],
        'examen.resultat' => ['categorie' => 'examens', 'label' => 'Résultat d\'examen', 'description' => 'Votre résultat est publié.', 'audiences' => ['eleve']],
        'examen.inscription_parent' => ['categorie' => 'examens', 'label' => 'Inscription à un examen', 'description' => 'Votre enfant est inscrit à un examen.', 'audiences' => ['parent']],
        'examen.rappel_parent' => ['categorie' => 'examens', 'label' => 'Rappel d\'examen', 'description' => 'Rappel avant l\'examen de votre enfant.', 'audiences' => ['parent']],
        'examen.resultat_parent' => ['categorie' => 'examens', 'label' => 'Résultat d\'examen', 'description' => 'Le résultat de votre enfant est publié.', 'audiences' => ['parent']],
        'examen.session_creee' => ['categorie' => 'examens', 'label' => 'Session d\'examen programmée', 'description' => 'Une session d\'examen est créée pour votre cycle.', 'audiences' => ['directeur', 'secretaire']],
        'examen.session_modifiee' => ['categorie' => 'examens', 'label' => 'Session d\'examen mise à jour', 'description' => 'Une session d\'examen de votre cycle change.', 'audiences' => ['directeur', 'secretaire']],
        'examen.resultats_resume' => ['categorie' => 'examens', 'label' => 'Bilan des résultats', 'description' => 'Synthèse des résultats d\'une session.', 'audiences' => ['directeur']],

        // Mon compte (toujours actives)
        'compte.bienvenue' => ['categorie' => 'compte', 'label' => 'Bienvenue', 'description' => 'Message d\'accueil à la création du compte.', 'audiences' => ['tous']],
        'compte.mot_de_passe' => ['categorie' => 'compte', 'label' => 'Mot de passe modifié', 'description' => 'Alerte de sécurité quand votre mot de passe change.', 'audiences' => ['tous']],
        'compte.mot_de_passe_defaut' => ['categorie' => 'compte', 'label' => 'Mot de passe à personnaliser', 'description' => 'Vous utilisez encore le mot de passe fourni.', 'audiences' => ['tous']],
        'compte.role' => ['categorie' => 'compte', 'label' => 'Rôle modifié', 'description' => 'Vos accès dans l\'application changent.', 'audiences' => ['tous']],
        'compte.identifiants_parents' => ['categorie' => 'compte', 'label' => 'Comptes parents créés', 'description' => 'Les accès de vos parents sont prêts.', 'audiences' => ['eleve']],

        // Système
        'systeme.tache_echouee' => ['categorie' => 'systeme', 'label' => 'Tâche planifiée en échec', 'description' => 'Une tâche automatique a échoué.', 'audiences' => ['admin']],
        'systeme.tache_executee' => ['categorie' => 'systeme', 'label' => 'Tâche planifiée exécutée', 'description' => 'Compte rendu d\'une tâche automatique.', 'audiences' => ['admin']],
    ];

    public static function existe(string $code): bool
    {
        return isset(self::TYPES[$code]);
    }

    public static function estVerrouille(string $code): bool
    {
        return in_array(self::TYPES[$code]['categorie'] ?? null, self::CATEGORIES_VERROUILLEES, true);
    }

    /**
     * Familles de rôle du compte (un directeur également professeur reçoit les deux jeux).
     */
    public static function familles(User $user): array
    {
        $familles = array_keys(array_filter([
            'admin' => $user->isAdmin(),
            'directeur' => $user->isDirecteur(),
            'comptable' => $user->isComptable(),
            'secretaire' => $user->isSecretaire(),
            'surveillant' => $user->isSurveillant(),
            'professeur' => $user->isProfesseur(),
            'eleve' => $user->isEleve(),
            'parent' => $user->isParent(),
        ]));

        if (array_intersect($familles, ['directeur', 'comptable', 'secretaire', 'surveillant', 'professeur'])) {
            $familles[] = 'personnel';
        }

        $familles[] = 'tous';

        return $familles;
    }

    /**
     * Codes que le compte peut recevoir.
     */
    public static function codesPour(User $user): array
    {
        $familles = self::familles($user);

        return array_keys(array_filter(
            self::TYPES,
            fn ($type) => (bool) array_intersect($type['audiences'], $familles)
        ));
    }

    /**
     * Types visibles par le compte, groupés par catégorie dans l'ordre de AlerteNotification::CATEGORIES.
     *
     * @return array<string, array{label: string, icone: string, verrouillee: bool, types: array<string, array>}>
     */
    public static function pourUtilisateur(User $user): array
    {
        $codes = self::codesPour($user);
        $groupes = [];

        foreach (AlerteNotification::CATEGORIES as $cle => $categorie) {
            $types = array_intersect_key(
                array_filter(self::TYPES, fn ($type) => $type['categorie'] === $cle),
                array_flip($codes)
            );

            if ($types) {
                $groupes[$cle] = $categorie + [
                    'verrouillee' => in_array($cle, self::CATEGORIES_VERROUILLEES, true),
                    'types' => $types,
                ];
            }
        }

        return $groupes;
    }
}
