<?php

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Donnees fictives pour le developpement et les demonstrations : comptes
     * a mots de passe fixes, professeurs, classes, cours, eleves, evaluations
     * et notes. Suppose les donnees de reference deja presentes
     * (Database\Seeders\ReferenceDataSeeder).
     *
     * Refuse de s'executer en production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('DemoSeeder refuse de s\'executer en production (APP_ENV=production).');

            return;
        }

        $this->call([
            UserSeeder::class,
            ProfesseurSeeder::class,
            ClasseSeeder::class,
            CoursSeeder::class,
            EleveSeeder::class,
            EvaluationSeeder::class,
            NoteSeeder::class,
        ]);

        $this->command->info('');
        $this->command->info('Resume de la demo:');
        $this->command->info('- 4 cycles (Maternelle, Primaire, College, Lycee)');
        $this->command->info('- 15 promotions (niveaux)');
        $this->command->info('- 30 classes (2 par promotion)');
        $this->command->info('- ~25 professeurs');
        $this->command->info('- ~750 eleves (20-25 par classe)');
        $this->command->info('- Evaluations (2 interros + 1 devoir + 1 compo par trimestre/cours)');
        $this->command->info('- Notes pour chaque eleve/evaluation');
    }
}
