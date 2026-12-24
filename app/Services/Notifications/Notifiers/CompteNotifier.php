<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\Eleve;
use App\Models\User;
use App\Notifications\AlerteNotification as A;
use App\Services\EleveCompteService;
use Illuminate\Support\Facades\Hash;

/**
 * Catalogue I : comptes et sécurité.
 */
class CompteNotifier extends Notifier
{
    /** I1 : bienvenue au nouvel utilisateur (déclenché à la création de tout compte). */
    public function bienvenue(User $user): void
    {
        $this->proteger(function () use ($user) {
            $this->envoyer($user, A::make(
                'compte.bienvenue', 'compte',
                'Bienvenue sur ' . config('app.name') . ' !',
                "Bonjour {$user->prenom}, votre compte est prêt. Pensez à choisir un mot de passe personnel depuis « Mon profil ».",
                route('profile.edit'),
                'primary',
                'fa-hand-sparkles'
            )->cle("bienvenue:{$user->id}"), false);
        });
    }

    /** I2 : mot de passe réinitialisé par un administrateur. */
    public function motDePasseReinitialise(User $user): void
    {
        $this->proteger(function () use ($user) {
            $this->envoyer($user, A::make(
                'compte.mot_de_passe', 'compte',
                'Mot de passe réinitialisé',
                'Votre mot de passe a été réinitialisé par ' . (auth()->user()?->nomComplet() ?? "l'administration")
                    . ". Si vous n'en êtes pas à l'origine, contactez l'administration.",
                route('profile.edit'),
                'warning',
                'fa-key'
            ));
        });
    }

    /** I3 : rôle modifié. */
    public function roleModifie(User $user): void
    {
        $this->proteger(function () use ($user) {
            $user->load('roles');

            $this->envoyer($user, A::make(
                'compte.role', 'compte',
                'Vos accès ont changé',
                'Votre rôle est désormais : ' . $user->roleLabelAccorde() . '.',
                route('dashboard'),
                'info',
                'fa-user-tag'
            ));
        });
    }

    /** I4 : mot de passe par défaut toujours utilisé (vérifié à la connexion, au plus une fois par semaine). */
    public function verifierMotDePasseParDefaut(User $user, string $motDePasseSaisi): void
    {
        $this->proteger(function () use ($user, $motDePasseSaisi) {
            if ($motDePasseSaisi !== EleveCompteService::MOT_DE_PASSE_PAR_DEFAUT || !Hash::check($motDePasseSaisi, $user->password)) {
                return;
            }

            $this->envoyer($user, A::make(
                'compte.mot_de_passe_defaut', 'compte',
                'Changez votre mot de passe',
                "Vous utilisez toujours le mot de passe fourni à la création du compte. Choisissez-en un personnel pour sécuriser votre compte.",
                route('profile.edit'),
                'danger',
                'fa-shield-alt'
            )->cle("mdp-defaut:{$user->id}:" . now()->format('o-W')), false);
        });
    }

    /** I5 : comptes des parents créés, identifiants à transmettre (consultables dans l'espace élève). */
    public function identifiantsParents(Eleve $eleve): void
    {
        $this->proteger(function () use ($eleve) {
            $this->envoyer($this->dest->eleve($eleve), A::make(
                'compte.identifiants_parents', 'compte',
                'Comptes de vos parents créés',
                "Les comptes de vos parents ont été créés : retrouvez leurs identifiants dans votre espace et transmettez-les-leur.",
                route('espace-eleve.index') . '#comptes-parents',
                'primary',
                'fa-users'
            ), false);
        });
    }
}
