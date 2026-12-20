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
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isEleve() && !$request->routeIs(...self::ROUTES_AUTORISEES)) {
            if ($request->expectsJson()) {
                abort(403, 'Accès réservé.');
            }

            return redirect()->route('espace-eleve.index');
        }

        return $next($request);
    }
}
