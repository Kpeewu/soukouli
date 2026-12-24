<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\AlerteNotification;
use App\Notifications\CatalogueNotifications;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Point d'entrée unique pour envoyer des notifications in-app.
 *
 * - L'auteur de l'action (utilisateur connecté) est exclu des destinataires.
 * - Les insertions sont groupées par paquets : un envoi à toute l'école reste rapide
 *   malgré la file d'attente synchrone.
 * - Une notification portant une clé (AlerteNotification::cle) n'est envoyée qu'une
 *   fois par utilisateur : c'est l'anti-doublon des rappels planifiés.
 * - Aucune exception ne remonte : une notification ratée ne doit jamais faire échouer
 *   l'action métier qui l'a déclenchée.
 */
class NotificationService
{
    private const TAILLE_PAQUET = 500;

    public function __construct(public DestinatairesResolver $destinataires)
    {
    }

    /**
     * Envoie la notification aux destinataires. Retourne le nombre de notifications créées.
     *
     * @param  Builder|Collection|array|User|int|null  $destinataires
     */
    public function envoyer($destinataires, AlerteNotification $notification, bool $exclureAuteur = true): int
    {
        $auteurId = $exclureAuteur && auth()->check() ? (int) auth()->id() : null;
        $total = 0;

        // Exécuté après la validation de la transaction en cours (immédiatement s'il n'y en a pas) :
        // pas de notification pour une action annulée, et sous PostgreSQL une insertion ratée
        // n'invalide pas la transaction métier.
        DB::afterCommit(function () use ($destinataires, $notification, $auteurId, &$total) {
            $total = $this->inserer($destinataires, $notification, $auteurId);
        });

        return $total;
    }

    private function inserer($destinataires, AlerteNotification $notification, ?int $auteurId): int
    {
        try {
            $ids = $this->resoudreIds($destinataires);

            if ($auteurId) {
                $ids = $ids->reject(fn ($id) => $id === $auteurId)->values();
            }

            $ids = $this->retirerDesactives($ids, $notification->code);

            if ($ids->isEmpty()) {
                return 0;
            }

            $type = (new User)->getMorphClass();

            if ($notification->cle) {
                $dejaNotifies = DB::table('notifications')
                    ->where('notifiable_type', $type)
                    ->whereIn('notifiable_id', $ids->all())
                    ->where('data->cle', $notification->cle)
                    ->pluck('notifiable_id')
                    ->map(fn ($id) => (int) $id);

                $ids = $ids->diff($dejaNotifies)->values();
            }

            $total = 0;
            $maintenant = now();
            $data = json_encode($notification->toArray(new User), JSON_UNESCAPED_UNICODE);

            foreach ($ids->chunk(self::TAILLE_PAQUET) as $paquet) {
                $lignes = $paquet->map(fn ($id) => [
                    'id' => (string) Str::uuid(),
                    'type' => $notification->code,
                    'notifiable_type' => $type,
                    'notifiable_id' => $id,
                    'data' => $data,
                    'read_at' => null,
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ])->values()->all();

                DB::table('notifications')->insert($lignes);
                $total += count($lignes);
            }

            return $total;
        } catch (Throwable $e) {
            Log::error("Échec de l'envoi de la notification {$notification->code} : " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return 0;
        }
    }

    /**
     * Retire les utilisateurs qui ont désactivé ce type dans leurs paramètres.
     * Les types verrouillés (sécurité du compte) sont toujours envoyés.
     */
    private function retirerDesactives(Collection $ids, string $code): Collection
    {
        if ($ids->isEmpty() || CatalogueNotifications::estVerrouille($code)) {
            return $ids;
        }

        $desactives = collect();

        foreach ($ids->chunk(self::TAILLE_PAQUET * 10) as $paquet) {
            $desactives = $desactives->merge(
                DB::table('users')
                    ->whereIn('id', $paquet->all())
                    ->whereJsonContains('notifications_desactivees', $code)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
            );
        }

        return $desactives->isEmpty() ? $ids : $ids->diff($desactives)->values();
    }

    /**
     * Variante sans exclusion de l'auteur (utile quand l'utilisateur est lui-même la cible, ex: bienvenue).
     */
    public function envoyerAussiAAuteur($destinataires, AlerteNotification $notification): int
    {
        return $this->envoyer($destinataires, $notification, false);
    }

    /**
     * Exécute un bloc d'envoi sans jamais laisser remonter d'exception (construction du message comprise).
     */
    public function securiser(callable $envoi): void
    {
        try {
            $envoi($this, $this->destinataires);
        } catch (Throwable $e) {
            Log::error("Échec de la préparation d'une notification : " . $e->getMessage(), ['exception' => $e]);
        }
    }

    /**
     * @param  Builder|Collection|array|User|int|null  $destinataires
     */
    private function resoudreIds($destinataires): Collection
    {
        if ($destinataires === null) {
            return collect();
        }

        if ($destinataires instanceof Builder) {
            $ids = $destinataires->pluck('users.id');
        } elseif ($destinataires instanceof User) {
            $ids = collect([$destinataires->id]);
        } elseif (is_int($destinataires)) {
            $ids = collect([$destinataires]);
        } else {
            $ids = collect($destinataires)->flatMap(function ($item) {
                if ($item instanceof Builder) {
                    return $item->pluck('users.id');
                }
                if ($item instanceof User) {
                    return [$item->id];
                }

                return $item === null ? [] : [$item];
            });
        }

        return $ids->filter()->map(fn ($id) => (int) $id)->unique()->values();
    }
}
