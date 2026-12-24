<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConsulteEleve;
use App\Models\Eleve;
use App\Models\Trimestre;
use App\Models\User;
use App\Services\ParentCompteService;
use Illuminate\Support\Facades\Auth;

/**
 * Espace d'un parent (père, mère ou tuteur) connecté : consultation en lecture seule
 * de l'espace de chacun de ses enfants.
 */
class EspaceParentController extends Controller
{
    use ConsulteEleve;

    protected function espace(): string
    {
        return 'parent';
    }

    protected function lienEspace(string $page, Eleve $eleve, array $params = []): string
    {
        $nom = $page === 'index' ? 'enfant' : $page;

        return route('espace-parent.' . $nom, array_merge([$eleve], $params));
    }

    private function parentConnecte(): User
    {
        $user = Auth::user();
        if (!$user->isParent()) {
            abort(403, 'Cet espace est réservé aux parents.');
        }

        return $user;
    }

    /**
     * L'élève doit être l'un des enfants du parent connecté.
     */
    private function enfantAutorise(Eleve $eleve): array
    {
        $user = $this->parentConnecte();

        if (!$user->enfants()->whereKey($eleve->id)->exists()) {
            abort(403, "Cet élève n'est pas rattaché à votre compte.");
        }

        return [$eleve, $this->classeDe($eleve)];
    }

    public function index()
    {
        $enfants = $this->parentConnecte()->enfants()->orderBy('prenom')->get();

        if ($enfants->count() === 1) {
            return redirect()->route('espace-parent.enfant', $enfants->first());
        }

        $resumes = $enfants->map(function (Eleve $eleve) {
            $classe = $eleve->getClasseActuelle();

            return [
                'eleve' => $eleve,
                'classe' => $classe,
                'lien' => ParentCompteService::LIENS[$eleve->pivot->lien] ?? null,
                'soldeRestant' => $classe ? max(0, $eleve->getSoldeRestant()) : 0,
            ];
        });

        return view('espace_parent.index', ['resumes' => $resumes]);
    }

    public function enfant(Eleve $eleve)
    {
        return $this->vueAccueil(...$this->enfantAutorise($eleve));
    }

    public function devoirsMaison(Eleve $eleve)
    {
        return $this->vueDevoirsMaison(...$this->enfantAutorise($eleve));
    }

    public function emploiDuTemps(Eleve $eleve)
    {
        return $this->vueEmploiDuTemps(...$this->enfantAutorise($eleve));
    }

    public function notes(Eleve $eleve)
    {
        return $this->vueNotes(...$this->enfantAutorise($eleve));
    }

    public function bulletin(Eleve $eleve, Trimestre $trimestre)
    {
        [$eleve, $classe] = $this->enfantAutorise($eleve);

        return $this->reponseBulletin($eleve, $classe, $trimestre);
    }
}
