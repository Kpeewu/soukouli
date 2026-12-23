<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    /**
     * Donnees systeme/reference communes a toutes les installations (prod et
     * dev) : roles/permissions, annee scolaire courante, cycles et examens
     * officiels togolais, matieres de base, promotions/trimestres de l'annee
     * courante, parametres par defaut, regimes fiscaux et types de frais.
     *
     * Source unique : tout nouveau seeder de reference s'ajoute ici, et nulle
     * part ailleurs. Chaque seeder appele doit rester idempotent.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AnneeScolaireSeeder::class,
            CycleSeeder::class,
            ExamenOfficielSeeder::class,
            MatiereSeeder::class,
            PromotionSeeder::class,
            SettingsSeeder::class,
            RegimeFiscalSeeder::class,
            TypeFraisSeeder::class,
        ]);
    }
}
