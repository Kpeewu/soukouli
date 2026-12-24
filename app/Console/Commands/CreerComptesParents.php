<?php

namespace App\Console\Commands;

use App\Models\Eleve;
use App\Services\ParentCompteService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreerComptesParents extends Command
{
    protected $signature = 'parents:creer-comptes';

    protected $description = 'Crée les comptes parents (père, mère, tuteur) des élèves qui n\'en ont pas encore';

    public function handle(ParentCompteService $service): int
    {
        $total = 0;

        Eleve::orderBy('id')->chunkById(200, function ($eleves) use ($service, &$total) {
            foreach ($eleves as $eleve) {
                $comptes = DB::transaction(fn () => $service->creerComptes($eleve));
                foreach ($comptes as $compte) {
                    $total++;
                    $this->line("{$eleve->nom} {$eleve->prenom} — " . ParentCompteService::LIENS[$compte['lien']]
                        . " : {$compte['username']}" . ($compte['password'] ? '' : ' (compte existant rattaché)'));
                }
            }
        });

        $this->info("{$total} compte(s) parent(s) créé(s) ou rattaché(s). Les identifiants sont consultables dans l'espace de chaque élève.");

        return self::SUCCESS;
    }
}
