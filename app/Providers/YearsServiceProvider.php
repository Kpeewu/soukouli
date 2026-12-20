<?php

namespace App\Providers;

use App\Models\AnneeScolaire;
use App\Models\Eleve;
use Illuminate\Support\ServiceProvider;

class YearsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Calcule une seule fois par requete : le composer '*' est rappele pour chaque
        // vue et chaque composant Blade rendus.
        $anneesScolaires = null;

        view()->composer('*', function ($view) use (&$anneesScolaires) {
            $anneesScolaires ??= AnneeScolaire::all()->sortByDesc('annee');
            $view->with('anneesScolaires', $anneesScolaires);
        });
    }
}
