<?php

namespace App\Http\Controllers;

use App\Notifications\AlerteNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Centre de notifications in-app de l'utilisateur connecté : page de consultation,
 * flux JSON de la cloche, ouverture (lecture + redirection), marquage et suppression.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $categorie = $request->query('categorie');
        $nonLues = $request->boolean('non_lues');

        $notifications = $request->user()->notifications()
            ->when($categorie && isset(AlerteNotification::CATEGORIES[$categorie]), fn ($q) => $q->where('data->categorie', $categorie))
            ->when($nonLues, fn ($q) => $q->whereNull('read_at'))
            ->paginate(20)
            ->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'categories' => AlerteNotification::CATEGORIES,
            'categorie' => $categorie,
            'nonLues' => $nonLues,
            'totalNonLues' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Flux de la cloche de la barre de navigation (interrogé périodiquement).
     */
    public function recentes(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'count_non_lues' => $user->unreadNotifications()->count(),
            'notifications' => $user->notifications()->limit(10)->get()->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'titre' => $n->data['titre'] ?? '',
                'message' => $n->data['message'] ?? '',
                'icone' => $n->data['icone'] ?? 'fa-bell',
                'couleur' => $n->data['couleur'] ?? 'info',
                'lue' => $n->read_at !== null,
                'date' => $n->created_at?->diffForHumans(),
                'url' => route('notifications.ouvrir', $n->id),
            ]),
        ]);
    }

    /**
     * Marque la notification comme lue puis redirige vers sa cible.
     */
    public function ouvrir(Request $request, string $id): RedirectResponse
    {
        $notification = $this->trouver($request, $id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // On ne redirige que vers l'application elle-même
        if ($url && (str_starts_with($url, url('/')) || (str_starts_with($url, '/') && !str_starts_with($url, '//')))) {
            return redirect()->to($url);
        }

        return redirect()->route('notifications.index');
    }

    public function marquerLue(Request $request, string $id)
    {
        $this->trouver($request, $id)->markAsRead();

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : back();
    }

    public function toutLire(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : back()->with('alerte', ['type' => 'success', 'message' => 'Toutes les notifications ont été marquées comme lues.']);
    }

    public function destroy(Request $request, string $id)
    {
        $this->trouver($request, $id)->delete();

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : back()->with('alerte', ['type' => 'success', 'message' => 'Notification supprimée.']);
    }

    public function viderLues(Request $request)
    {
        $request->user()->readNotifications()->delete();

        return back()->with('alerte', ['type' => 'success', 'message' => 'Les notifications lues ont été supprimées.']);
    }

    /**
     * Notification appartenant à l'utilisateur connecté, 404 sinon.
     */
    private function trouver(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->where('id', $id)->firstOrFail();
    }
}
