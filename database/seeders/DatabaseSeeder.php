<?php

namespace Database\Seeders;

use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Point d'entree de `php artisan db:seed`.
     *
     * - En production : uniquement les donnees de reference + compte admin
     *   initial (ProductionSeeder).
     * - Ailleurs (dev/local) : donnees de reference + donnees de demo.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->info('=== Environnement de production : donnees de reference uniquement ===');
            $this->call(ProductionSeeder::class);

            return;
        }

        $this->command->info('=== Seeding des donnees de reference ===');
        $this->call(ReferenceDataSeeder::class);

        $this->command->info('=== Seeding des donnees de demo ===');
        $this->call(DemoSeeder::class);

        $this->command->info('=== Seeding termine avec succes! ===');
    }
}
