<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\AnneeNotifier;
use App\Exports\ElevesExport;
use App\Imports\ElevesImport;
use App\Models\AnneeScolaire;
use App\Models\Assiduite;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Promotion;
use App\Models\User;
use App\Services\AnneeScolaireGenerationService;
use App\Services\EleveCompteService;
use App\Services\EleveTransfertService;
use App\Services\ParentCompteService;
use App\Services\ImageService;
use App\Traits\FiltersByCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

class EleveController extends Controller
{
    use FiltersByCycle;

    protected ImageService $imageService;
    protected EleveTransfertService $transfertService;
    protected AnneeScolaireGenerationService $anneeService;

    public function __construct(
        ImageService $imageService,
        EleveTransfertService $transfertService,
        AnneeScolaireGenerationService $anneeService
    ) {
        $this->imageService = $imageService;
        $this->transfertService = $transfertService;
        $this->anneeService = $anneeService;
    }

    public function create()
    {
        if (!Auth::user()->isSecretaire()) {
            abort(403, 'Seuls les secrétaires peuvent inscrire un élève.');
        }

        $anneeCourante = AnneeScolaire::getAnneeScolaireActive();

        // Filtrer les promotions par annee scolaire courante et par cycle accessible
        $promotions = Promotion::with('classes')
            ->where('annee_scolaire_id', $anneeCourante->id)
            ->whereIn('cycle_id', $this->getAccessibleCycleIds())
            ->orderBy('cycle_id')
            ->orderBy('ordre')
            ->get();

        return view('eleve.create', compact('promotions'));
    }

    private const MESSAGES_PHOTO = [
        'profil.image' => 'La photo doit être une image (JPG, PNG…).',
        'profil.max' => 'La photo ne doit pas dépasser 5 Mo.',
        'profil.uploaded' => "La photo n'a pas pu être envoyée : elle est probablement trop volumineuse (2 Mo maximum).",
    ];

    public function store(Request $request)
    {
        if (!Auth::user()->isSecretaire()) {
            abort(403, 'Seuls les secrétaires peuvent inscrire un élève.');
        }

        $request->validate([
            'date_naissance' => 'required|date|before:'. date('Y-m-j'),
            'profil' => 'nullable|image|max:5120',
        ], self::MESSAGES_PHOTO);

        $url = url()->previous();

        // Vérifier que la classe appartient à un cycle accessible
        $classe = Classe::with('promotion')->find($request->classe_id);
        if (!$classe) {
            return redirect()->to($url)->with('notification', ['type' => 'danger', 'message' => 'Classe non trouvée']);
        }
        $this->authorizeAccessClasse($classe);

        $annee = AnneeScolaire::getAnneeScolaireActive()->annee;

        $pere = ['nom' => $request->nom_pere, 'prenom' => $request->prenom_pere, 'telephone' => $request->contact_pere, 'adresse' => $request->adresse_pere, 'profession' => $request->profession_pere, 'situation_matrimoniale' => $request->situation_matrimoniale_pere];

        $mere = ['nom' => $request->nom_mere, 'prenom' => $request->prenom_mere, 'telephone' => $request->contact_mere, 'adresse' => $request->adresse_mere, 'profession' => $request->profession_mere, 'situation_matrimoniale' => $request->situation_matrimoniale_mere];

        $contact_tuteur = ['nom' => $request->nom_tuteur, 'prenom' => $request->prenom_tuteur, 'telephone' => $request->contact_tuteur, 'adresse' => $request->adresse_tuteur, 'profession' => $request->profession_tuteur, 'situation_matrimoniale' => $request->situation_matrimoniale_tuteur];

        $sante = ['groupe' => $request->groupe_sanguin, 'problemes' => $request->problemes, 'restrictions' => $request->restrictions, 'medicaments' => $request->medicaments];

        $niveau = substr($classe->promotion->nom, 0, 3);

        $compteService = app(EleveCompteService::class);
        $matricule = $compteService->genererMatricule($request->nom, $request->prenom);



        // Gestion de la photo de profil avec redimensionnement
        $profil = null;
        if ($request->hasFile('profil')) {
            $profil = $this->imageService->uploadStudentPhoto(
                $request->file('profil'),
                $annee,
                $classe->nom,
                $matricule
            );
        }

        DB::beginTransaction();

        $eleve = Eleve::create([
            'nom' => strtoupper($request->nom),
            'prenom' => $request->prenom,
            'sexe' => $request->sexe,
            'profil' => $profil,
            'date_naissance' => $request->date_naissance,
            'lieu_naissance' => $request->lieu_naissance,
            'adresse' => $request->adresse,
            'matricule' => $matricule,
            'pere' => $pere,
            'mere' => $mere,
            'contact_tuteur' => $contact_tuteur,
            'sante' => $sante,
        ]);

        $user = $compteService->creerCompte($eleve);

        $comptesParents = app(ParentCompteService::class)->creerComptes($eleve);

        $eleve->classes()->attach($classe);

        $trimestres = $classe->promotion->trimestres;

        foreach ($trimestres as $trimestre) {
            Assiduite::create([
                'trimestre_id' => $trimestre->id,
                'eleve_id' => $eleve->id
            ]);
        }

        DB::commit();

        $message = "Élève {$eleve->prenom} {$eleve->nom} inscrit. Son compte utilisateur a été créé.";
        if ($comptesParents) {
            $message .= ' Comptes parents : ' . count($comptesParents) . ' créé(s) ou rattaché(s) ; leurs identifiants sont aussi consultables dans l\'espace de l\'élève.';
        }

        return redirect()->route('classe.index', $classe)
            ->with('notification', ['type' => 'success', 'message' => $message])
            ->with('identifiantsCompte', [
                'nom' => $eleve->prenom . ' ' . $eleve->nom,
                'username' => $user->username,
                'password' => EleveCompteService::MOT_DE_PASSE_PAR_DEFAUT,
                'note' => "Mot de passe par défaut : transmettez ces identifiants à l'élève, qui pourra changer son mot de passe depuis son profil.",
                'comptes' => array_map(fn (array $c) => [
                    'nom' => $c['nom'] . ' (' . ParentCompteService::LIENS[$c['lien']] . ')',
                    'username' => $c['username'],
                    'password' => $c['password'],
                ], $comptesParents),
            ]);
    }

    public function edit(Eleve $eleve, Classe $classe)
    {
        // Secrétaire de cycle (élèves de son cycle) ou secrétaire général (tous les cycles)
        if (!Auth::user()->isSecretaire() || !$this->canAccessEleve($eleve)) {
            abort(403, 'Seuls les secrétaires peuvent modifier les informations d\'un élève de leur cycle.');
        }

        $classeActuelle = $eleve->getClasseActuelle() ?? $classe;

        $classesDisponibles = Classe::where('promotion_id', $classeActuelle->promotion_id)
            ->where('id', '!=', $classeActuelle->id)
            ->orderBy('nom')
            ->get();

        $data = [
            'eleve' => $eleve,
            'classe' => $classeActuelle,
            'classes_disponibles' => $classesDisponibles
        ];

        return view('eleve.edit', $data);
    }

    public function update(Request $request, Eleve $eleve)
    {
        // Secrétaire de cycle (élèves de son cycle) ou secrétaire général (tous les cycles)
        if (!Auth::user()->isSecretaire() || !$this->canAccessEleve($eleve)) {
            abort(403, 'Seuls les secrétaires peuvent modifier les informations d\'un élève de leur cycle.');
        }

        $url = url()->previous();

        $annee = AnneeScolaire::getAnneeScolaireActive()->annee;

        $pere = ['nom' => $request->nom_pere, 'prenom' => $request->prenom_pere, 'telephone' => $request->contact_pere, 'adresse' => $request->adresse_pere, 'profession' => $request->profession_pere, 'situation_matrimoniale' => $request->situation_matrimoniale_pere];

        $mere = ['nom' => $request->nom_mere, 'prenom' => $request->prenom_mere, 'telephone' => $request->contact_mere, 'adresse' => $request->adresse_mere, 'profession' => $request->profession_mere, 'situation_matrimoniale' => $request->situation_matrimoniale_mere];

        $contact_tuteur = ['nom' => $request->nom_tuteur, 'prenom' => $request->prenom_tuteur, 'telephone' => $request->contact_tuteur, 'adresse' => $request->adresse_tuteur, 'profession' => $request->profession_tuteur, 'situation_matrimoniale' => $request->situation_matrimoniale_tuteur];

        $sante = ['groupe' => $request->groupe_sanguin, 'problemes' => $request->problemes, 'restrictions' => $request->restrictions, 'medicaments' => $request->medicaments];

        // La classe actuelle en base fait foi pour determiner s'il y a un
        // changement de classe a operer, pas la valeur soumise par le client.
        $ancienneClasse = $eleve->getClasseActuelle();
        $classe = Classe::find($request->classe_id);

        if (!$classe) {
            return redirect()->to($url)->with('notification', ['type' => 'danger', 'message' => 'Classe non trouvée']);
        }


        // Le matricule est attribué une seule fois à la création (voir store()) et n'est jamais
        // recalculé ici : c'est un identifiant stable, pas une valeur dérivée du nom/prénom qui
        // devrait changer à chaque modification du profil (et qui pourrait alors entrer en
        // collision avec le matricule d'un autre élève).
        $request->validate(['profil' => 'nullable|image|max:5120'], self::MESSAGES_PHOTO);

        // Même traitement qu'à l'inscription : photo redimensionnée, stockée sur le disque public
        $profil = $eleve->profil;
        if ($request->photo_change === "1" && $request->hasFile('profil')) {
            $profil = $this->imageService->uploadStudentPhoto($request->file('profil'), $annee, $classe->nom, $eleve->matricule);
            if ($eleve->profil && $eleve->profil !== $profil) {
                $this->imageService->deleteStudentPhoto($eleve->profil);
            }
        }

        $changementClasse = null;
        $comptesParents = [];

        DB::transaction(function () use ($eleve, $request, $profil, $pere, $mere, $contact_tuteur, $sante, $ancienneClasse, $classe, &$changementClasse, &$comptesParents) {
            $eleve->update([
                'nom' => strtoupper($request->nom),
                'prenom' => $request->prenom,
                'sexe' => $request->sexe,
                'profil' => $profil,
                'date_naissance' => $request->date_naissance,
                'lieu_naissance' => $request->lieu_naissance,
                'adresse' => $request->adresse,
                'pere' => $pere,
                'mere' => $mere,
                'contact_tuteur' => $contact_tuteur,
                'sante' => $sante,
            ]);

            // Un parent renseigné après l'inscription reçoit son compte (sans effet sur les comptes existants)
            $comptesParents = app(ParentCompteService::class)->creerComptes($eleve);

            if ($ancienneClasse && $classe->id !== $ancienneClasse->id) {
                $this->authorizeAccessClasse($ancienneClasse);
                $this->authorizeAccessClasse($classe);
                $changementClasse = $this->transfertService->changerClasse($eleve, $ancienneClasse, $classe);
            } elseif (!$ancienneClasse) {
                $this->authorizeAccessClasse($classe);
                $eleve->classes()->attach($classe->id);
            }
        });

        $message = 'Elève modifié';
        if ($changementClasse) {
            $message .= '. Changement de classe : ' . $changementClasse['ancienne_classe'] . ' -> ' . $changementClasse['nouvelle_classe']
                . ' (' . $changementClasse['notes_reportees'] . ' note(s) de devoir/composition reportée(s))';
        }

        $redirection = redirect()->route('classe.index', $classe);

        if ($comptesParents) {
            $message .= '. Compte(s) parent(s) créé(s) ou rattaché(s) : ' . count($comptesParents);
            $redirection->with('identifiantsCompte', [
                'nom' => $eleve->prenom . ' ' . $eleve->nom,
                'comptes' => array_map(fn (array $c) => [
                    'nom' => $c['nom'] . ' (' . ParentCompteService::LIENS[$c['lien']] . ')',
                    'username' => $c['username'],
                    'password' => $c['password'],
                ], $comptesParents),
            ]);
        }

        return $redirection->with('notification', ['type' => 'success', 'message' => $message]);
    }


    public function destroy(Eleve $eleve)
    {
        $user = Auth::user();
        if (!$user->getSecretaireCycle() || !$this->canAccessEleve($eleve)) {
            abort(403, 'Seuls les secrétaires de cycle peuvent supprimer un élève.');
        }

        $url = url()->previous();
        $eleve->delete();
        return redirect()->to($url)->with('notification', ['type' => 'success', 'message' => 'Elève supprimé']);
    }

    /**
     * Directeur ou secrétaire ayant accès à la classe.
     */
    private function authorizeChangementClasse(Classe $classe): void
    {
        $user = Auth::user();
        if (!$user->isDirecteur() && !$user->isSecretaire()) {
            abort(403, 'Seuls le directeur et le secrétaire peuvent changer des élèves de classe ou de série.');
        }
        $this->authorizeAccessClasse($classe);
    }

    /**
     * Élèves sélectionnés (ids séparés par des virgules) dont la classe actuelle
     * est bien la classe source.
     */
    private function elevesSelectionnes(string $ids, Classe $classe)
    {
        $ids = array_filter(array_map('intval', explode(',', $ids)));

        return Eleve::whereIn('id', $ids)->get()
            ->filter(fn (Eleve $eleve) => optional($eleve->getClasseActuelle())->id === $classe->id);
    }

    public function changerClasseMultiple(Request $request, Classe $classe)
    {
        $this->authorizeChangementClasse($classe);

        $request->validate([
            'eleves' => 'required|string',
            'classe_cible_id' => 'required|integer|exists:classes,id',
        ]);

        $classeCible = Classe::findOrFail($request->classe_cible_id);
        $this->authorizeAccessClasse($classeCible);

        if ($classeCible->promotion_id !== $classe->promotion_id || $classeCible->id === $classe->id) {
            return back()->with('notification', ['type' => 'danger', 'message' => 'La classe de destination doit être une autre classe du même niveau et de la même série.']);
        }

        $eleves = $this->elevesSelectionnes($request->eleves, $classe);
        if ($eleves->isEmpty()) {
            return back()->with('notification', ['type' => 'warning', 'message' => 'Aucun élève valide sélectionné.']);
        }

        $notesReportees = 0;
        DB::transaction(function () use ($eleves, $classe, $classeCible, &$notesReportees) {
            foreach ($eleves as $eleve) {
                $resultat = $this->transfertService->changerClasse($eleve, $classe, $classeCible);
                $notesReportees += $resultat['notes_reportees'];
            }
        });

        return redirect()->route('classe.index', $classe)->with('notification', [
            'type' => 'success',
            'message' => $eleves->count() . ' élève(s) transféré(s) en ' . $classeCible->nom
                . ' (' . $notesReportees . ' note(s) de devoir/composition reportée(s))',
        ]);
    }

    public function changerSerieMultiple(Request $request, Classe $classe)
    {
        $this->authorizeChangementClasse($classe);

        $request->validate([
            'eleves' => 'required|string',
            'classe_cible_id' => 'required|integer|exists:classes,id',
            'notes' => 'required|in:migrer,abandonner',
        ]);

        $classeCible = Classe::with('promotion')->findOrFail($request->classe_cible_id);
        $this->authorizeAccessClasse($classeCible);

        $eleves = $this->elevesSelectionnes($request->eleves, $classe);
        if ($eleves->isEmpty()) {
            return back()->with('notification', ['type' => 'warning', 'message' => 'Aucun élève valide sélectionné.']);
        }

        $migrerNotes = $request->notes === 'migrer';
        $notesReportees = 0;
        $notesIgnorees = 0;

        try {
            DB::transaction(function () use ($eleves, $classe, $classeCible, $migrerNotes, &$notesReportees, &$notesIgnorees) {
                foreach ($eleves as $eleve) {
                    $resultat = $this->transfertService->changerSerie($eleve, $classe, $classeCible, $migrerNotes);
                    $notesReportees += $resultat['notes_reportees'];
                    $notesIgnorees += $resultat['notes_ignorees'];
                }
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('notification', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        $message = $eleves->count() . ' élève(s) transféré(s) en ' . $classeCible->nom . '. ';
        if ($migrerNotes) {
            $message .= $notesReportees . ' note(s) migrée(s)';
            if ($notesIgnorees > 0) {
                $message .= ', ' . $notesIgnorees . ' note(s) non migrée(s) (matières absentes de la nouvelle série)';
            }
        } else {
            $message .= 'Les notes de l\'ancienne série n\'ont pas été migrées.';
        }

        return redirect()->route('classe.index', $classe)->with('notification', ['type' => 'success', 'message' => $message]);
    }

    public function passageAnneeSup(Request $request, Classe $classe)
    {
        $user = $request->user();
        if (!$user->isDirecteur() || $user->hasRole('directeur_general')) {
            abort(403, 'Seul le directeur du cycle peut valider le passage en classe supérieure.');
        }
        $this->authorizeAccessClasse($classe);

        $url = url()->previous();

        $eleves_id = explode(',', $request->eleves);

        $promotion = $classe->promotion;
        $cycle = $promotion->cycle;
        $niveauActuel = $promotion->nom;

        $currentAnneeScolaire = AnneeScolaire::getAnneeScolaire();
        if (!$currentAnneeScolaire) {
            return redirect()->to($url)->with('notification', [
                'type' => 'warning',
                'message' => 'Aucune année scolaire courante trouvée.'
            ]);
        }

        $nextLabel = $this->anneeService->calculerLabelAnneeSuivante();
        $nextYear = AnneeScolaire::where('annee', $nextLabel)->first();

        if (!$nextYear) {
            return redirect()->to($url)->with('notification', [
                'type' => 'warning',
                'message' => "Impossible de faire passer les élèves en classe supérieure, l'année scolaire suivante ({$nextLabel}) n'existe pas encore. Veuillez d'abord la générer."
            ]);
        }

        // Determiner le niveau suivant en utilisant les methodes dynamiques du Cycle
        $niveauSuivant = $cycle->getNiveauSuivant($niveauActuel);
        $cycleCible = $cycle;
        $specialisationCible = $promotion->specialisation_id;

        if ($niveauSuivant === null) {
            // Dernier niveau du cycle, verifier le passage au cycle suivant
            if ($cycle->hasCycleSuivant()) {
                $cycleCible = $cycle->cycleSuivant;
                $niveauSuivant = $cycleCible->getPremierNiveau();
                // Le changement de cycle ne conserve pas de serie/filiere : le
                // cycle suivant peut avoir une liste de series differente.
                $specialisationCible = null;
            } else {
                return redirect()->to($url)->with('notification', [
                    'type' => 'warning',
                    'message' => 'Le passage en classe superieure est impossible pour les eleves de ' . $niveauActuel . ' (fin de scolarite)'
                ]);
            }
        }

        // Trouver la promotion cible : meme serie/filiere que la promotion
        // d'origine, pour ne pas melanger des eleves de series differentes
        // dans une meme promotion quand le niveau suivant en comporte plusieurs.
        $promotionSuivante = Promotion::with(['classes', 'trimestres'])
            ->where('annee_scolaire_id', $nextYear->id)
            ->where('cycle_id', $cycleCible->id)
            ->where('nom', $niveauSuivant)
            ->where('specialisation_id', $specialisationCible)
            ->first();

        if (!$promotionSuivante || $promotionSuivante->classes->isEmpty()) {
            return redirect()->to($url)->with('notification', [
                'type' => 'danger',
                'message' => 'La classe de destination n\'existe pas pour l\'annee suivante'
            ]);
        }

        $classeSuivante = $promotionSuivante->classes->first();
        $elevesTraites = 0;
        $elevesPasses = [];

        foreach ($eleves_id as $id) {
            $eleve = Eleve::find($id);
            if (!$eleve) continue;

            // Verifier si l'eleve n'est pas deja inscrit dans une classe de la nouvelle annee
            $dejaInscrit = $eleve->classes()
                ->whereHas('promotion', function ($q) use ($nextYear) {
                    $q->where('annee_scolaire_id', $nextYear->id);
                })
                ->exists();

            if ($dejaInscrit) {
                continue;
            }

            // Inscrire l'eleve dans la nouvelle classe
            $eleve->classes()->attach($classeSuivante);
            $eleve->update(['redoublant' => false]);

            // Creer les enregistrements d'assiduite
            foreach ($promotionSuivante->trimestres as $trimestre) {
                Assiduite::firstOrCreate([
                    'trimestre_id' => $trimestre->id,
                    'eleve_id' => $eleve->id
                ]);
            }

            $elevesTraites++;
            $elevesPasses[] = $eleve;
        }

        app(AnneeNotifier::class)->passageManuel($elevesPasses, $niveauSuivant, $nextYear);

        if ($elevesTraites === 0) {
            return redirect()->to($url)->with('notification', [
                'type' => 'warning',
                'message' => 'Les eleves selectionnes sont deja passes en classe superieure'
            ]);
        }

        return redirect()->to($url)->with('notification', [
            'type' => 'success',
            'message' => $elevesTraites . ' eleve(s) passe(s) en ' . $niveauSuivant . ' avec succes'
        ]);
    }

    public function export(Request $request, Classe $classe)
    {
        $formats = [
            'xlsx' => \Maatwebsite\Excel\Excel::XLSX,
            'csv' => \Maatwebsite\Excel\Excel::CSV,
            'ods' => \Maatwebsite\Excel\Excel::ODS,
        ];

        $format = $request->query('format', 'xlsx');
        abort_unless(array_key_exists($format, $formats), 400);

        return Excel::download(new ElevesExport($classe), $classe->nom . '.' . $format, $formats[$format]);
    }

    public function importPage(Classe $classe)
    {
        $data = [
            'classe' => $classe
        ];

        return view('eleve.import.form', $data);
    }

    public function import(Request $request)
    {
        Excel::import(new ElevesImport, $request->file('excel'));
        return $this->redirectBack('dashboard')->with('notification', ['type' => 'success', 'message' => 'Élèves importés']);
    }

    public function template()
    {
        return Storage::download('templates/template_eleves.xlsx');
    }
}
