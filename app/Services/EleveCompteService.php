<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Création et rattachement du compte utilisateur d'un élève.
 */
class EleveCompteService
{
    public const MOT_DE_PASSE_PAR_DEFAUT = 'monavenir1234';

    /**
     * Génère un matricule unique : initiale du prénom + premier nom + 2 caractères aléatoires + année.
     */
    public function genererMatricule(string $nom, string $prenom): string
    {
        $annee = substr((string) (AnneeScolaire::getAnneeScolaireActive()?->annee ?? date('Y')), 0, 4);
        $base = Str::lower(Str::ascii(substr($prenom, 0, 1) . explode(' ', trim($nom))[0]));
        $base = preg_replace('/[^a-z0-9]/', '', $base);

        do {
            $matricule = $base . Str::lower(Str::random(1)) . rand(0, 9) . $annee;
        } while (Eleve::where('matricule', $matricule)->exists() || User::where('username', $matricule)->exists());

        return $matricule;
    }

    /**
     * Crée (ou rattache) le compte de l'élève, avec le rôle "eleve".
     * Idempotent : si l'élève a déjà un compte, s'assure seulement du rôle.
     */
    public function creerCompte(Eleve $eleve): User
    {
        if ($eleve->user_id && ($user = User::find($eleve->user_id))) {
            if (!$user->hasRole('eleve')) {
                $user->assignRole('eleve');
            }
            return $user;
        }

        if (!$eleve->matricule) {
            $eleve->matricule = $this->genererMatricule($eleve->nom, $eleve->prenom);
        }

        // Compte orphelin déjà créé avec ce matricule (ancien code d'inscription) : on le rattache
        $user = User::whereRaw('LOWER(username) = ?', [Str::lower($eleve->matricule)])
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', '!=', 'eleve'))
            ->whereNotIn('id', Eleve::whereNotNull('user_id')->pluck('user_id'))
            ->first();

        if ($user) {
            $user->username = Str::lower($eleve->matricule);
        } else {
            $username = Str::lower($eleve->matricule);
            $base = $username;
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = $base . $counter++;
            }
            $user = new User(['username' => $username, 'password' => self::MOT_DE_PASSE_PAR_DEFAUT]);
        }

        $user->nom = $user->nom ?: $eleve->nom;
        $user->prenom = $user->prenom ?: $eleve->prenom;
        $user->save();

        if (!$user->hasRole('eleve')) {
            $user->assignRole('eleve');
        }

        $eleve->user_id = $user->id;
        $eleve->save();

        return $user;
    }
}
