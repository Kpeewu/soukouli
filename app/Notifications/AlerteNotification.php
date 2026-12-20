<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notification in-app générique. Le contenu est construit par les catalogues
 * de messages (App\Notifications\Messages\*), un par domaine fonctionnel.
 *
 * Le "code" (ex: devoir.nouveau) est enregistré dans la colonne type, ce qui
 * permet de retrouver le cas d'utilisation à l'origine de chaque notification.
 */
class AlerteNotification extends Notification
{
    public const COULEURS = ['success', 'info', 'warning', 'danger', 'primary'];

    public const CATEGORIES = [
        'devoirs' => ['label' => 'Devoirs', 'icone' => 'fa-book'],
        'notes' => ['label' => 'Évaluations et notes', 'icone' => 'fa-pen-alt'],
        'assiduite' => ['label' => 'Assiduité', 'icone' => 'fa-user-clock'],
        'frais' => ['label' => 'Frais scolaires', 'icone' => 'fa-money-bill-wave'],
        'salaires' => ['label' => 'Salaires', 'icone' => 'fa-wallet'],
        'edt' => ['label' => 'Emploi du temps', 'icone' => 'fa-calendar-alt'],
        'annee' => ['label' => 'Année scolaire', 'icone' => 'fa-graduation-cap'],
        'examens' => ['label' => 'Examens', 'icone' => 'fa-award'],
        'compte' => ['label' => 'Mon compte', 'icone' => 'fa-user-shield'],
        'systeme' => ['label' => 'Système', 'icone' => 'fa-cogs'],
    ];

    public ?string $cle = null;

    public function __construct(
        public string $code,
        public string $categorie,
        public string $titre,
        public string $message,
        public ?string $url = null,
        public string $couleur = 'info',
        public ?string $icone = null,
    ) {
        $this->id = (string) Str::uuid();
    }

    /**
     * Fabrique concise utilisée par les catalogues de messages.
     */
    public static function make(string $code, string $categorie, string $titre, string $message, ?string $url = null, string $couleur = 'info', ?string $icone = null): self
    {
        return new self($code, $categorie, $titre, $message, $url, $couleur, $icone);
    }

    /**
     * Clé d'unicité : une notification portant la même clé n'est envoyée qu'une fois au même utilisateur.
     */
    public function cle(?string $cle): self
    {
        $this->cle = $cle;

        return $this;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->code;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'categorie' => $this->categorie,
            'titre' => $this->titre,
            'message' => $this->message,
            'url' => $this->url,
            'icone' => $this->icone ?? (self::CATEGORIES[$this->categorie]['icone'] ?? 'fa-bell'),
            'couleur' => in_array($this->couleur, self::COULEURS, true) ? $this->couleur : 'info',
            'cle' => $this->cle,
        ];
    }
}
