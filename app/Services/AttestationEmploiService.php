<?php

namespace App\Services;

use App\Models\AttestationEmploi;
use App\Models\Setting;
use App\Models\User;
use App\Support\RolePermissions;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Attestations d'emploi generees en libre-service par le personnel, signees
 * (image) par le directeur general et verifiables par QR code.
 */
class AttestationEmploiService
{
    /**
     * Le personnel administratif et les enseignants peuvent generer leur attestation.
     */
    public function estEligible(User $user): bool
    {
        if ($user->hasRole(RolePermissions::staffRoleNames())) {
            return true;
        }

        return $user->isProfesseur() && $user->professeur !== null;
    }

    /**
     * Raison pour laquelle une attestation ne peut pas etre generee, ou null si tout est pret.
     */
    public function motifIndisponibilite(): ?string
    {
        if (!$this->signataire()) {
            return 'Aucun directeur général n\'est enregistré dans l\'application.';
        }

        if (!Setting::getImagePath('dg_signature')) {
            return 'La signature du directeur général n\'a pas encore été configurée.';
        }

        return null;
    }

    public function signataire(): ?User
    {
        return User::role('directeur_general')->orderBy('id')->first();
    }

    /**
     * Cree l'attestation (numero, jeton de verification et instantane des informations imprimees).
     */
    public function generer(User $user): AttestationEmploi
    {
        if (!$this->estEligible($user)) {
            throw new RuntimeException('Vous n\'êtes pas autorisé à générer une attestation d\'emploi.');
        }

        if ($motif = $this->motifIndisponibilite()) {
            throw new RuntimeException($motif);
        }

        $employe = $this->resoudreEmploye($user);
        $signataire = $this->signataire();

        $snapshot = $employe + [
            'signataire_nom' => trim(($signataire->prenom ?? '') . ' ' . ($signataire->nom ?? '')),
            'signataire_civilite' => $signataire->civilite,
            'signataire_titre' => $signataire->accordTitre('Le Directeur Général', 'La Directrice Générale'),
        ];

        return DB::transaction(function () use ($user, $snapshot) {
            return AttestationEmploi::create([
                'numero' => AttestationEmploi::genererNumero(),
                'token' => AttestationEmploi::genererToken(),
                'user_id' => $user->id,
                'professeur_id' => $user->isProfesseur() ? $user->professeur?->id : null,
                'snapshot' => $snapshot,
                'generated_at' => now(),
            ]);
        });
    }

    /**
     * Informations de l'employe imprimees sur l'attestation. Pour un enseignant, la fiche
     * professeur fait foi (nom, sexe, matricule, date d'embauche).
     */
    public function resoudreEmploye(User $user): array
    {
        if ($user->isProfesseur() && $user->professeur) {
            $prof = $user->professeur;
            $feminin = $prof->sexe === 'F';
            $statut = $prof->type === \App\Models\Professeur::TYPE_VACATAIRE
                ? 'vacataire'
                : ($feminin ? 'permanente' : 'permanent');

            return [
                'nom' => $prof->nom ?: $user->nom,
                'prenom' => $prof->prenom ?: $user->prenom,
                'civilite' => $feminin ? 'Mme' : 'M',
                'fonction' => ($feminin ? 'Enseignante' : 'Enseignant') . ' ' . $statut,
                'matricule' => $prof->matricule,
                'date_embauche' => $prof->date_embauche?->toDateString(),
            ];
        }

        return [
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'civilite' => $user->civilite,
            'fonction' => $this->fonctionPersonnel($user),
            'matricule' => $user->matricule,
            'date_embauche' => $user->date_embauche?->toDateString(),
        ];
    }

    /**
     * Ex. "Directrice générale", "Comptable du cycle Primaire", "Surveillant général".
     */
    private function fonctionPersonnel(User $user): string
    {
        $libelle = $user->roleLabelAccorde();
        $role = $user->getRoleNames()->first(fn ($r) => in_array($r, RolePermissions::staffRoleNames(), true));

        if (!$role) {
            return $libelle;
        }

        if (str_ends_with($role, '_general')) {
            return $libelle . ' ' . $user->accordTitre('général', 'générale');
        }

        $cycle = match (true) {
            $user->isDirecteur() => $user->getManagedCycle(),
            $user->isComptable() => $user->getComptableCycle(),
            $user->isSecretaire() => $user->getSecretaireCycle(),
            $user->isSurveillant() => $user->getSurveillantCycle(),
            default => null,
        };

        return $cycle ? $libelle . ' du cycle ' . $cycle->nom : $libelle;
    }

    /**
     * Rend le PDF d'une attestation a partir de son instantane.
     */
    public function pdf(AttestationEmploi $attestation)
    {
        $urlVerification = route('attestations-emploi.verifier', $attestation->token);

        $data = [
            'attestation' => $attestation,
            'a' => $attestation->snapshot,
            'school' => Setting::schoolInfo(),
            'logo' => is_file(Setting::getLogoPath()) ? Setting::getLogoPath() : null,
            'signature' => $this->dataUri(Setting::getImagePath('dg_signature')),
            'cachet' => $this->dataUri(Setting::getImagePath('school_cachet')),
            'qrCode' => $this->qrCode($urlVerification),
            'urlVerification' => $urlVerification,
        ];

        return Pdf::loadView('pdf.attestation-emploi', $data)->setPaper('a4');
    }

    public function nomFichier(AttestationEmploi $attestation): string
    {
        return 'attestation_emploi_' . $attestation->numero . '.pdf';
    }

    /**
     * Image integree directement au PDF (independant du chroot de dompdf).
     */
    private function dataUri(?string $path): ?string
    {
        if (!$path || !is_file($path)) {
            return null;
        }

        return 'data:' . (mime_content_type($path) ?: 'image/png') . ';base64,' . base64_encode(file_get_contents($path));
    }

    private function qrCode(string $url): string
    {
        $result = (new Builder(
            writer: new PngWriter(),
            data: $url,
            size: 240,
            margin: 0,
        ))->build();

        return $result->getDataUri();
    }
}
