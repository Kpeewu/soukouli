<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Support\PdfAssets;

/**
 * Cartes scolaires : donnees imprimees, lien de verification (QR code) et validite.
 *
 * Le lien de verification est signe (HMAC) : il n'est pas stocke en base et ne peut pas etre
 * fabrique sans la cle de l'application. Une carte est valable pendant son annee scolaire :
 * elle expire des que celle-ci n'est plus l'annee courante (bascule d'annee).
 */
class CarteEtudiantService
{
    public const VALIDE = 'valide';
    public const EXPIREE = 'expiree';
    public const NON_INSCRIT = 'non_inscrit';

    public function token(Eleve $eleve, AnneeScolaire $annee): string
    {
        return $eleve->id . '-' . $annee->id . '-' . $this->signature($eleve->id, $annee->id);
    }

    /**
     * Eleve et annee d'un lien de verification, ou null si le lien est invalide ou falsifie.
     *
     * @return array{eleve: Eleve, annee: AnneeScolaire}|null
     */
    public function resoudre(string $token): ?array
    {
        if (!preg_match('/^(\d+)-(\d+)-([a-f0-9]{24})$/', $token, $m)) {
            return null;
        }

        [, $eleveId, $anneeId, $signature] = $m;

        if (!hash_equals($this->signature((int) $eleveId, (int) $anneeId), $signature)) {
            return null;
        }

        $eleve = Eleve::find($eleveId);
        $annee = AnneeScolaire::find($anneeId);

        return $eleve && $annee ? ['eleve' => $eleve, 'annee' => $annee] : null;
    }

    public function statut(Eleve $eleve, AnneeScolaire $annee): string
    {
        $inscrit = $eleve->classes()
            ->whereHas('promotion', fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->exists();

        if (!$inscrit) {
            return self::NON_INSCRIT;
        }

        return $annee->courant ? self::VALIDE : self::EXPIREE;
    }

    /**
     * Personne a prevenir en cas d'urgence : le tuteur, a defaut le pere, a defaut la mere
     * (le premier dont le telephone est renseigne).
     *
     * @return array{nom: string, telephone: string, lien: ?string}|null
     */
    public function personneAPrevenir(Eleve $eleve): ?array
    {
        $candidats = [
            [$eleve->contact_tuteur, null],
            [$eleve->pere, 'Père'],
            [$eleve->mere, 'Mère'],
        ];

        foreach ($candidats as [$contact, $lienParDefaut]) {
            if (empty($contact['telephone'])) {
                continue;
            }

            return [
                'nom' => trim(mb_strtoupper((string) ($contact['nom'] ?? '')) . ' ' . ($contact['prenom'] ?? '')),
                'telephone' => $contact['telephone'],
                'lien' => $contact['lien'] ?? $lienParDefaut ?? 'Tuteur',
            ];
        }

        return null;
    }

    /**
     * Donnees de chaque carte a imprimer (photo recadree, QR code, contact d'urgence).
     */
    public function preparer(Classe $classe, iterable $eleves, string $photoParDefaut): array
    {
        $annee = $classe->promotion->anneeScolaire;
        $defaut = PdfAssets::photoIdentite($photoParDefaut);

        $cartes = [];
        foreach ($eleves as $eleve) {
            $url = route('cartes.verifier', $this->token($eleve, $annee));

            $cartes[] = [
                'eleve' => $eleve,
                'photo' => PdfAssets::photoIdentite($eleve->photoPath()) ?? $defaut,
                'qrCode' => PdfAssets::qrCode($url, 220),
                'urlVerification' => $url,
                'aPrevenir' => $this->personneAPrevenir($eleve),
            ];
        }

        return $cartes;
    }

    private function signature(int $eleveId, int $anneeId): string
    {
        return substr(hash_hmac('sha256', "carte-etudiante|{$eleveId}|{$anneeId}", (string) config('app.key')), 0, 24);
    }
}
