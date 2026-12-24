<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\User;
use App\Services\Notifications\Notifiers\CompteNotifier;
use Illuminate\Support\Str;

/**
 * Création et rattachement des comptes parents d'un élève (père, mère, tuteur).
 *
 * Le père et la mère ont chacun un compte ; le tuteur n'en a un que s'il est une autre personne.
 * Un parent déjà connu (même téléphone) garde son compte : le nouvel enfant y est simplement rattaché.
 */
class ParentCompteService
{
    public const LIENS = [
        'pere' => 'Père',
        'mere' => 'Mère',
        'tuteur' => 'Tuteur',
    ];

    /** Alphabet du mot de passe généré, sans caractères ambigus (0/O, 1/l/I). */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Crée ou rattache les comptes parents manquants de l'élève. Idempotent.
     *
     * @return array<int, array{lien: string, nom: string, username: string, password: ?string}>
     *         Comptes rattachés lors de cet appel (password null pour un compte existant, déjà en possession du parent).
     */
    public function creerComptes(Eleve $eleve): array
    {
        $existants = $eleve->parents()->get()->keyBy(fn (User $u) => $u->pivot->lien);
        $rattaches = [];

        foreach ($this->candidats($eleve) as $lien => $infos) {
            if ($existants->has($lien)) {
                continue;
            }

            [$user, $motDePasse] = $this->trouverOuCreer($lien, $infos);

            $eleve->parents()->attach($user->id, ['lien' => $lien]);

            $rattaches[] = [
                'lien' => $lien,
                'nom' => $user->nomComplet(),
                'username' => $user->username,
                'password' => $motDePasse,
            ];
        }

        if ($rattaches) {
            app(CompteNotifier::class)->identifiantsParents($eleve);
        }

        return $rattaches;
    }

    /**
     * Personnes pour lesquelles un compte est attendu, indexées par lien.
     *
     * @return array<string, array{nom: string, prenom: string, telephone: ?string}>
     */
    public function candidats(Eleve $eleve): array
    {
        $candidats = [];

        foreach (['pere' => $eleve->pere, 'mere' => $eleve->mere] as $lien => $infos) {
            if ($personne = $this->personne($infos)) {
                $candidats[$lien] = $personne;
            }
        }

        $tuteur = $this->personne($eleve->contact_tuteur);
        if ($tuteur && !collect($candidats)->contains(fn ($p) => $this->memePersonne($p, $tuteur))) {
            $candidats['tuteur'] = $tuteur;
        }

        return $candidats;
    }

    /**
     * Informations exploitables d'un parent (null sans nom ni prénom).
     */
    private function personne($infos): ?array
    {
        if (!is_array($infos)) {
            return null;
        }

        $nom = trim((string) ($infos['nom'] ?? ''));
        $prenom = trim((string) ($infos['prenom'] ?? ''));

        if ($nom === '' && $prenom === '') {
            return null;
        }

        $telephone = trim((string) ($infos['telephone'] ?? ''));

        return ['nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone !== '' ? $telephone : null];
    }

    private function memePersonne(array $a, array $b): bool
    {
        $telA = $this->normaliserTelephone($a['telephone']);
        if ($telA !== '' && $telA === $this->normaliserTelephone($b['telephone'])) {
            return true;
        }

        return $this->normaliserNom($a) === $this->normaliserNom($b);
    }

    private function normaliserNom(array $p): string
    {
        return preg_replace('/\s+/', ' ', Str::lower(Str::ascii(trim($p['nom'] . ' ' . $p['prenom']))));
    }

    private function normaliserTelephone(?string $telephone): string
    {
        return preg_replace('/\D/', '', (string) $telephone);
    }

    /**
     * @return array{0: User, 1: ?string} Compte et mot de passe en clair (null si le compte existait déjà)
     */
    private function trouverOuCreer(string $lien, array $infos): array
    {
        if ($user = $this->parentParTelephone($infos['telephone'])) {
            return [$user, null];
        }

        $motDePasse = $this->genererMotDePasse();

        $user = new User([
            'username' => $this->genererUsername($infos['nom'], $infos['prenom']),
            'password' => $motDePasse,
            'nom' => $infos['nom'] !== '' ? Str::upper($infos['nom']) : null,
            'prenom' => $infos['prenom'] !== '' ? $infos['prenom'] : null,
            'telephone' => $infos['telephone'],
            'civilite' => match ($lien) {
                'pere' => 'M',
                'mere' => 'Mme',
                default => null,
            },
        ]);
        $user->mot_de_passe_initial = $motDePasse;
        $user->save();
        $user->assignRole('parent');

        return [$user, $motDePasse];
    }

    /**
     * Compte parent existant portant le même numéro de téléphone (frère ou sœur déjà inscrit).
     */
    private function parentParTelephone(?string $telephone): ?User
    {
        $chiffres = $this->normaliserTelephone($telephone);
        if (strlen($chiffres) < 6) {
            return null;
        }

        return User::role('parent')
            ->where('telephone', 'like', '%' . substr($chiffres, -2))
            ->get()
            ->first(fn (User $u) => $this->normaliserTelephone($u->telephone) === $chiffres);
    }

    /**
     * Initiale du prénom + premier nom + 3 chiffres, ex. "kdossou482".
     */
    private function genererUsername(string $nom, string $prenom): string
    {
        $base = Str::lower(Str::ascii(Str::substr($prenom, 0, 1) . (explode(' ', $nom)[0] ?? '')));
        $base = preg_replace('/[^a-z0-9]/', '', $base) ?: 'parent';

        do {
            $username = $base . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
        } while (User::where('username', $username)->exists());

        return $username;
    }

    private function genererMotDePasse(int $longueur = 8): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $motDePasse = '';
        for ($i = 0; $i < $longueur; $i++) {
            $motDePasse .= self::ALPHABET[random_int(0, $max)];
        }

        return $motDePasse;
    }
}
