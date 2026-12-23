<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Seed uniquement ce qui est necessaire a une nouvelle installation
     * client : les donnees de reference (voir ReferenceDataSeeder) et un
     * compte administrateur initial au mot de passe aleatoire.
     *
     * Les donnees de demo (Database\Seeders\Demo : ~750 eleves fictifs,
     * professeurs fictifs, notes fictives, comptes a mots de passe fixes) ne
     * doivent jamais tourner sur la base de donnees d'un client.
     */
    public function run(): void
    {
        $this->call([
            ReferenceDataSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
