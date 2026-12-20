<?php

namespace App\Console\Commands;

use App\Services\Notifications\Notifiers\SystemeNotifier;
use App\Services\PassageElevesService;
use Illuminate\Console\Command;
use RuntimeException;

class PassageEleves extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'eleves:passage';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Declenche le passage des eleves en annee superieure';

    public function __construct(private PassageElevesService $service)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $stats = $this->service->executerPassageComplet();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->info('Passage des eleves pour l\'annee ' . $stats['nouvelle_annee']->annee);

        foreach ($stats['erreurs'] as $erreur) {
            $this->error("Erreur pour l'eleve {$erreur}");
        }

        $this->newLine();
        $this->info('=== Statistiques du passage ===');
        $this->line("Eleves passes en classe superieure: {$stats['nb_passes']}");
        $this->line("Eleves redoublants: {$stats['nb_redoublants']}");
        $this->line("Eleves diplomes (fin de scolarite): {$stats['nb_diplomes']}");
        if ($stats['nb_erreurs'] > 0) {
            $this->error("Erreurs rencontrees: {$stats['nb_erreurs']}");
        }

        // J2 : résumé aux administrateurs quand le passage a effectivement traité des élèves
        $traites = $stats['nb_passes'] + $stats['nb_redoublants'] + $stats['nb_diplomes'];
        if ($traites > 0 || $stats['nb_erreurs'] > 0) {
            app(SystemeNotifier::class)->tacheExecutee(
                'Passage des élèves',
                "Année {$stats['nouvelle_annee']->annee} : {$stats['nb_passes']} admis, {$stats['nb_redoublants']} redoublant(s), "
                    . "{$stats['nb_diplomes']} fin(s) de scolarité, {$stats['nb_erreurs']} erreur(s)."
            );
        }
    }
}
