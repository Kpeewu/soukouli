<?php

namespace Database\Seeders;

use App\Models\AnneeScolaire;
use App\Models\Cycle;
use App\Models\ExamenOfficiel;
use App\Models\Matiere;
use App\Models\Promotion;
use App\Models\Trimestre;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $anneeScolaire = AnneeScolaire::where('courant', true)->first();

        if (!$anneeScolaire) {
            $this->command->error('Aucune annee scolaire courante trouvee!');
            return;
        }

        // Recuperer tous les cycles
        $cycles = Cycle::orderBy('ordre')->get();

        // Matieres par cycle (tronc commun, utilise aussi comme base pour les
        // niveaux du Lycee qui n'ont pas encore de serie, ex: 2nde)
        $matieresParCycle = [
            'MATERNELLE' => ['Lecture', 'Ecriture', 'Calcul', 'Arts Plastiques', 'Musique', 'Education Physique et Sportive'],
            'PRIMAIRE' => ['Francais', 'Mathematiques', 'Eveil Scientifique', 'Histoire-Geographie', 'Education Civique et Morale', 'Education Physique et Sportive', 'Arts Plastiques', 'Musique'],
            'COLLEGE' => ['Francais', 'Mathematiques', 'Anglais', 'Physique-Chimie', 'Sciences de la Vie et de la Terre', 'Histoire-Geographie', 'Education Civique et Morale', 'Education Physique et Sportive'],
            'LYCEE' => ['Francais', 'Mathematiques', 'Anglais', 'Physique-Chimie', 'Sciences de la Vie et de la Terre', 'Histoire-Geographie', 'Philosophie', 'Education Physique et Sportive'],
        ];

        // Niveaux du Lycee qui se repartissent en series (2nde reste un tronc
        // commun, comme dans le systeme togolais reel), et sous-ensemble
        // representatif de series a seeder (un lycee n'offre jamais les 12 a
        // la fois) - matieres propres a chacune, en plus du tronc commun
        // Francais/Anglais/Histoire-Geographie/EPS.
        $niveauxAvecSerie = ['1ere', 'Tle'];
        $matieresCommunesLycee = ['Francais', 'Anglais', 'Histoire-Geographie', 'Education Physique et Sportive'];
        $matieresParSerie = [
            'A4' => array_merge($matieresCommunesLycee, ['Philosophie', 'Mathematiques', 'Espagnol']),
            'C' => array_merge($matieresCommunesLycee, ['Mathematiques', 'Physique-Chimie', 'Philosophie']),
            'D' => array_merge($matieresCommunesLycee, ['Mathematiques', 'Sciences de la Vie et de la Terre', 'Physique-Chimie', 'Philosophie']),
            'G2' => array_merge($matieresCommunesLycee, ['Mathematiques', 'Comptabilite', 'Economie']),
        ];

        foreach ($cycles as $cycle) {
            $promotionNames = $cycle->getDefaultPromotions();
            $promotionsAvecExamen = $cycle->getPromotionsAvecExamen();

            $seriesDuCycle = $cycle->supports_specialisation
                ? $cycle->specialisations()->whereIn('nom', array_keys($matieresParSerie))->ordered()->get()
                : collect();

            foreach ($promotionNames as $promotionName) {
                // Determiner si cette promotion a un examen officiel
                $aExamen = in_array($promotionName, $promotionsAvecExamen);
                $examenOfficiel = null;

                if ($aExamen) {
                    $examenOfficiel = ExamenOfficiel::where('cycle_id', $cycle->id)
                        ->where('niveau_requis', $promotionName)
                        ->first();
                }

                // Pour un niveau avec series, une promotion par serie du sous-ensemble
                // seede ; sinon (tronc commun) une seule promotion generique.
                $specialisations = (in_array($promotionName, $niveauxAvecSerie) && $seriesDuCycle->isNotEmpty())
                    ? $seriesDuCycle
                    : collect([null]);

                foreach ($specialisations as $specialisation) {
                    $promotion = Promotion::firstOrCreate(
                        [
                            'nom' => $promotionName,
                            'annee_scolaire_id' => $anneeScolaire->id,
                            'cycle_id' => $cycle->id,
                            'specialisation_id' => $specialisation->id ?? null,
                        ],
                        [
                            'type_periode' => 'trimestre',
                            'a_examen_officiel' => $aExamen,
                            'examen_officiel_id' => $examenOfficiel?->id
                        ]
                    );

                    // Creer les trimestres si pas encore crees
                    if ($promotion->trimestres()->count() === 0) {
                        $nombrePeriodes = $promotion->type_periode === 'semestre' ? 2 : 3;
                        $typePeriode = $promotion->type_periode === 'semestre' ? 'Semestre' : 'Trimestre';

                        for ($j = 1; $j <= $nombrePeriodes; $j++) {
                            Trimestre::create([
                                'intitule' => $typePeriode . ' ' . $j . ' ' . $promotion->libelleComplet . ' ' . $anneeScolaire->annee,
                                'promotion_id' => $promotion->id
                            ]);
                        }
                    }

                    // Attacher les matieres a la promotion : programme propre a la
                    // serie s'il est defini, sinon le tronc commun du cycle.
                    $nomsMatieres = $specialisation && isset($matieresParSerie[$specialisation->nom])
                        ? $matieresParSerie[$specialisation->nom]
                        : ($matieresParCycle[$cycle->code] ?? []);

                    if (!empty($nomsMatieres)) {
                        $matieres = Matiere::whereIn('intitule', $nomsMatieres)->get();
                        $promotion->matieres()->syncWithoutDetaching($matieres->pluck('id'));
                    }
                }
            }

            $this->command->info("Promotions creees pour le cycle: {$cycle->nom}");
        }
    }
}
