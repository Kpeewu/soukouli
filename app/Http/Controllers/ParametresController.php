<?php

namespace App\Http\Controllers;

use App\Notifications\CatalogueNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Paramètres personnels de l'utilisateur connecté (tous les comptes, élèves et parents compris).
 * À ne pas confondre avec SettingsController (paramètres de l'établissement, DG/SG).
 */
class ParametresController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return view('parametres.index', [
            'categories' => CatalogueNotifications::pourUtilisateur($user),
            'desactivees' => $user->notifications_desactivees ?? [],
        ]);
    }

    public function updateNotifications(Request $request)
    {
        $user = Auth::user();
        $visibles = CatalogueNotifications::codesPour($user);

        $request->validate([
            'actives' => 'nullable|array',
            'actives.*' => ['string', Rule::in($visibles)],
        ]);

        $actives = $request->input('actives', []);

        // Types visibles non cochés (hors verrouillés), conservés avec les codes désactivés
        // hors de sa vue : un changement de rôle ne fait pas perdre les préférences.
        $desactivesVisibles = array_filter(
            array_diff($visibles, $actives),
            fn ($code) => !CatalogueNotifications::estVerrouille($code)
        );
        $desactivesHorsVue = array_diff($user->notifications_desactivees ?? [], $visibles);

        $user->notifications_desactivees = array_values(array_unique(array_merge($desactivesHorsVue, $desactivesVisibles))) ?: null;
        $user->save();

        return redirect()->route('parametres.index')
            ->with('notification', ['type' => 'success', 'message' => 'Préférences de notification enregistrées.']);
    }
}
