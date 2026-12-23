<?php

namespace App\Http\Controllers;

use App\Services\ThemeService;

class ThemeController extends Controller
{
    /**
     * Feuille de style OneUI recoloree aux couleurs du theme (publique : la page de connexion l'utilise).
     */
    public function css(string $fichier, ThemeService $theme)
    {
        $css = $theme->css($fichier);
        abort_if($css === null, 404);

        return response($css, 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            // L'adresse porte la version des couleurs (?v=) : un changement de theme invalide le cache
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
