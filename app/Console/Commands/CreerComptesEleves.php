<?php

namespace App\Console\Commands;

use App\Models\Eleve;
use App\Services\EleveCompteService;
use App\Services\Notifications\Notifiers\CompteNotifier;
use Illuminate\Console\Command;

class CreerComptesEleves extends Command
{
    protected $signature = 'eleves:creer-comptes';

    protected $description = 'Crée les comptes utilisateurs (rôle élève) des élèves qui n\'en ont pas encore';

    public function handle(EleveCompteService $service, CompteNotifier $notifier): int
    {
        $crees = 0;

        Eleve::orderBy('id')->chunkById(200, function ($eleves) use ($service, $notifier, &$crees) {
            foreach ($eleves as $eleve) {
                $avait = $eleve->user_id !== null;
                $user = $service->creerCompte($eleve);
                if (!$avait) {
                    $crees++;
                    // Parents déjà rattachés : l'élève est prévenu que leurs identifiants l'attendent dans son espace
                    if ($eleve->parents()->exists()) {
                        $notifier->identifiantsParents($eleve);
                    }
                    $this->line("{$eleve->nom} {$eleve->prenom} : {$user->username}");
                }
            }
        });

        $this->info("{$crees} compte(s) élève créé(s) ou rattaché(s). Mot de passe par défaut : " . EleveCompteService::MOT_DE_PASSE_PAR_DEFAUT);

        return self::SUCCESS;
    }
}
