<?php

namespace App\Console\Commands;

use App\Models\Eleve;
use App\Services\EleveCompteService;
use Illuminate\Console\Command;

class CreerComptesEleves extends Command
{
    protected $signature = 'eleves:creer-comptes';

    protected $description = 'Crée les comptes utilisateurs (rôle élève) des élèves qui n\'en ont pas encore';

    public function handle(EleveCompteService $service): int
    {
        $crees = 0;

        Eleve::orderBy('id')->chunkById(200, function ($eleves) use ($service, &$crees) {
            foreach ($eleves as $eleve) {
                $avait = $eleve->user_id !== null;
                $user = $service->creerCompte($eleve);
                if (!$avait) {
                    $crees++;
                    $this->line("{$eleve->nom} {$eleve->prenom} : {$user->username}");
                }
            }
        });

        $this->info("{$crees} compte(s) élève créé(s) ou rattaché(s). Mot de passe par défaut : " . EleveCompteService::MOT_DE_PASSE_PAR_DEFAUT);

        return self::SUCCESS;
    }
}
