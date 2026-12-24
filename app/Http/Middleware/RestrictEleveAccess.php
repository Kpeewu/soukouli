<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictEleveAccess
{
    /**
     * Routes accessibles à un compte élève. Tout le reste de l'application
     * (gestion scolaire, comptabilité, administration) lui est interdit.
     */
    private const ROUTES_AUTORISEES = [
        'espace-eleve.*',
        'notifications.*',
        'dashboard',
        'profile.edit',
        'profile.update',
        'parametres.*',
        'logout',
    ];

    /**
     * Routes accessibles à un compte parent : son espace, le fichier joint d'un devoir
     * (droit vérifié dans le contrôleur) et les pages communes.
     */
    private const ROUTES_AUTORISEES_PARENT = [
        'espace-parent.*',
        'espace-eleve.devoir-fichier',
        'notifications.*',
        'dashboard',
        'profile.edit',
        'profile.update',
        'parametres.*',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isEleve() && !$request->routeIs(...self::ROUTES_AUTORISEES)) {
            return $this->refuser($request, 'espace-eleve.index');
        }

        if ($user && $user->isParent() && !$request->routeIs(...self::ROUTES_AUTORISEES_PARENT)) {
            return $this->refuser($request, 'espace-parent.index');
        }

        return $next($request);
    }

    private function refuser(Request $request, string $accueil): Response
    {
        if ($request->expectsJson()) {
            abort(403, 'Accès réservé.');
        }

        return redirect()->route($accueil);
    }
}
