<?php

namespace App\Services\Notifications\Notifiers;

use App\Models\Cours;
use App\Models\Eleve;
use App\Notifications\AlerteNotification;
use App\Services\Notifications\DestinatairesResolver;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Base des "notifiers" : un par domaine fonctionnel. Chaque méthode publique correspond
 * à un cas d'utilisation du catalogue : elle construit le message, résout les
 * destinataires et envoie. Aucune exception ne remonte vers l'action métier.
 */
abstract class Notifier
{
    public function __construct(
        protected NotificationService $service,
        protected DestinatairesResolver $dest,
    ) {
    }

    /**
     * Envoie (l'auteur de l'action est exclu par défaut).
     */
    protected function envoyer($destinataires, AlerteNotification $notification, bool $exclureAuteur = true): int
    {
        return $this->service->envoyer($destinataires, $notification, $exclureAuteur);
    }

    /**
     * Envoie aux parents de l'élève la version "parent" d'un événement le concernant.
     * Le titre est préfixé par le prénom de l'enfant (utile pour une fratrie) et le lien
     * mène à la page de cet enfant dans l'espace parent.
     *
     * @param  string  $code  code de l'événement élève ; "_parent" y est ajouté
     * @param  string  $page  page de l'espace parent : enfant, notes, devoirs-maison, emploi-du-temps
     */
    protected function envoyerAuxParents(
        Eleve $eleve,
        string $code,
        string $categorie,
        string $titre,
        string $message,
        string $page = 'enfant',
        string $couleur = 'info',
        ?string $icone = null,
        ?string $cle = null,
        string $ancre = '',
    ): int {
        $notification = AlerteNotification::make(
            $code . '_parent',
            $categorie,
            trim("{$eleve->prenom} — {$titre}"),
            $message,
            route('espace-parent.' . $page, $eleve) . $ancre,
            $couleur,
            $icone
        );

        if ($cle) {
            $notification->cle($cle . ':parent');
        }

        return $this->envoyer($this->dest->parents($eleve), $notification, false);
    }

    /**
     * Exécute la préparation et l'envoi sans laisser remonter d'exception.
     */
    protected function proteger(callable $envoi): void
    {
        try {
            $envoi();
        } catch (Throwable $e) {
            Log::error('Notification non envoyée (' . static::class . ') : ' . $e->getMessage(), ['exception' => $e]);
        }
    }

    protected function date(?CarbonInterface $date): string
    {
        return $date ? $date->format('d/m/Y') : '';
    }

    protected function montant($valeur): string
    {
        return number_format((float) $valeur, 0, ',', ' ') . ' FCFA';
    }

    /**
     * Libellé "Matière — Classe" d'un cours.
     */
    protected function libelleCours(?Cours $cours): string
    {
        if (!$cours) {
            return '';
        }

        $cours->loadMissing('matiere', 'classe');

        return trim(($cours->matiere->intitule ?? 'Cours') . ' — ' . ($cours->classe->nom ?? ''), ' —');
    }
}
