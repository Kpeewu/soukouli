<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\DevoirNotifier;
use App\Models\AnneeScolaire;
use App\Models\Cours;
use App\Models\DevoirMaison;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Devoirs de maison : l'enseignant publie, pour un de ses cours, un travail à
 * faire à la maison (titre, consignes, date de rendu, fichier facultatif).
 * Le secrétaire du cycle peut aussi les gérer (cf. User::canManageCours).
 */
class DevoirMaisonController extends Controller
{
    private const DOSSIER = 'devoirs_maison';

    /**
     * Cours sur lesquels l'utilisateur connecté peut publier des devoirs,
     * limités à l'année scolaire active.
     */
    private function coursGerables(): Builder
    {
        $user = Auth::user();
        $annee = AnneeScolaire::getAnneeScolaireActive();

        $query = Cours::query()
            ->whereHas('classe.promotion', fn ($q) => $q->where('annee_scolaire_id', $annee?->id));

        if ($user->isProfesseur() && $user->professeur) {
            return $query->where('professeur_id', $user->professeur->id);
        }

        if ($cycle = $user->getSecretaireCycle()) {
            return $query->whereHas('classe.promotion', fn ($q) => $q->where('cycle_id', $cycle->id));
        }

        abort(403, 'Les devoirs de maison sont réservés aux enseignants.');
    }

    /** Cours gérables, triés par classe puis matière, pour le select du formulaire. */
    private function optionsCours()
    {
        return $this->coursGerables()->with('classe', 'matiere')->get()
            ->sortBy(fn ($c) => ($c->classe->nom ?? '') . ' ' . ($c->matiere->intitule ?? $c->nom))
            ->values();
    }

    private function authorizeCours(Cours $cours): void
    {
        if (!Auth::user()->canManageCours($cours)) {
            abort(403, 'Vous ne pouvez gérer que les devoirs de vos propres cours.');
        }
    }

    private function regles(): array
    {
        return [
            'cours_id' => ['required', 'integer', 'exists:cours,id'],
            'titre' => ['required', 'string', 'max:255'],
            'consignes' => ['required', 'string', 'max:10000'],
            'date_limite' => ['required', 'date'],
            'fichier' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    private function messages(): array
    {
        return [
            'date_limite.after_or_equal' => 'La date de rendu ne peut pas être dans le passé.',
            'fichier.mimes' => 'Le fichier doit être un PDF, un document Word ou une image (JPG, PNG).',
            'fichier.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ];
    }

    private function enregistrerFichier(UploadedFile $fichier, Cours $cours): array
    {
        $chemin = $fichier->storeAs(
            self::DOSSIER . '/' . $cours->id,
            uniqid('', true) . '.' . strtolower($fichier->getClientOriginalExtension())
        );

        return [
            'fichier_path' => $chemin,
            'fichier_nom' => mb_substr($fichier->getClientOriginalName(), 0, 255),
        ];
    }

    private function supprimerFichier(DevoirMaison $devoir): void
    {
        if ($devoir->fichier_path) {
            Storage::delete($devoir->fichier_path);
        }
    }

    public function index()
    {
        $devoirs = DevoirMaison::with('cours.classe', 'cours.matiere')
            ->whereIn('cours_id', $this->coursGerables()->select('id'))
            ->orderBy('date_limite')
            ->get();

        [$aVenir, $passes] = $devoirs->partition(fn ($d) => $d->date_limite->gte(today()));

        return view('devoir_maison.index', [
            'aVenir' => $aVenir,
            'passes' => $passes->sortByDesc('date_limite')->values(),
        ]);
    }

    public function create(Request $request)
    {
        $cours = $this->optionsCours();

        $selection = $cours->first(fn ($c) => $c->getRouteKey() === $request->query('cours'))?->id;

        return view('devoir_maison.create', [
            'devoir' => new DevoirMaison(['cours_id' => $selection]),
            'cours' => $cours,
        ]);
    }

    public function store(Request $request)
    {
        $regles = $this->regles();
        $regles['date_limite'][] = 'after_or_equal:today';
        $data = $request->validate($regles, $this->messages());

        $cours = Cours::with('classe.promotion')->findOrFail($data['cours_id']);
        $this->authorizeCours($cours);

        $devoir = new DevoirMaison([
            'cours_id' => $cours->id,
            'titre' => $data['titre'],
            'consignes' => $data['consignes'],
            'date_limite' => $data['date_limite'],
            'created_by' => Auth::id(),
        ]);

        if ($request->hasFile('fichier')) {
            $devoir->fill($this->enregistrerFichier($request->file('fichier'), $cours));
        }

        $devoir->save();

        app(DevoirNotifier::class)->nouveau($devoir);

        return redirect()->route('devoir_maison.index')->with('notification', [
            'type' => 'success',
            'message' => 'Le devoir de maison « ' . $devoir->titre . ' » a été publié.',
        ]);
    }

    public function edit(DevoirMaison $devoirMaison)
    {
        $devoirMaison->load('cours.classe.promotion');
        $this->authorizeCours($devoirMaison->cours);

        $cours = $this->optionsCours();

        return view('devoir_maison.edit', [
            'devoir' => $devoirMaison,
            'cours' => $cours,
        ]);
    }

    public function update(Request $request, DevoirMaison $devoirMaison)
    {
        $devoirMaison->load('cours.classe.promotion');
        $this->authorizeCours($devoirMaison->cours);

        $data = $request->validate($this->regles() + ['retirer_fichier' => ['nullable', 'boolean']], $this->messages());

        $cours = Cours::with('classe.promotion')->findOrFail($data['cours_id']);
        $this->authorizeCours($cours);

        $ancienneDate = $devoirMaison->date_limite?->toDateString();

        $devoirMaison->fill([
            'cours_id' => $cours->id,
            'titre' => $data['titre'],
            'consignes' => $data['consignes'],
            'date_limite' => $data['date_limite'],
        ]);

        if ($request->hasFile('fichier')) {
            $this->supprimerFichier($devoirMaison);
            $devoirMaison->fill($this->enregistrerFichier($request->file('fichier'), $cours));
        } elseif ($request->boolean('retirer_fichier')) {
            $this->supprimerFichier($devoirMaison);
            $devoirMaison->fill(['fichier_path' => null, 'fichier_nom' => null]);
        }

        $devoirMaison->save();

        app(DevoirNotifier::class)->modifie($devoirMaison->fresh('cours.matiere'), $ancienneDate);

        return redirect()->route('devoir_maison.index')->with('notification', [
            'type' => 'success',
            'message' => 'Le devoir de maison a été mis à jour.',
        ]);
    }

    public function destroy(DevoirMaison $devoirMaison)
    {
        $devoirMaison->load('cours.classe.promotion');
        $this->authorizeCours($devoirMaison->cours);

        $this->supprimerFichier($devoirMaison);
        app(DevoirNotifier::class)->supprime($devoirMaison);
        $devoirMaison->delete();

        return redirect()->route('devoir_maison.index')->with('notification', [
            'type' => 'success',
            'message' => 'Le devoir de maison a été supprimé.',
        ]);
    }

    /**
     * Téléchargement du fichier joint : enseignant/secrétaire du cours, direction,
     * élève actuellement inscrit dans la classe du cours, ou parent d'un tel élève.
     */
    public function fichier(DevoirMaison $devoirMaison)
    {
        $devoirMaison->load('cours.classe.promotion');
        $user = Auth::user();

        $autorise = $user->canManageCours($devoirMaison->cours)
            || $user->isDirecteur()
            || ($user->isEleve() && $user->eleve?->getClasseActuelle()?->id === $devoirMaison->cours->classe_id)
            || ($user->isParent() && $user->enfants->contains(fn ($enfant) => $enfant->getClasseActuelle()?->id === $devoirMaison->cours->classe_id));

        if (!$autorise) {
            abort(403, "Vous n'avez pas accès à ce fichier.");
        }

        if (!$devoirMaison->fichier_path || !Storage::exists($devoirMaison->fichier_path)) {
            abort(404, 'Fichier introuvable.');
        }

        return Storage::download($devoirMaison->fichier_path, $devoirMaison->fichier_nom ?: basename($devoirMaison->fichier_path));
    }
}
