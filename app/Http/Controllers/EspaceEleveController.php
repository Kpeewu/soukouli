<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConsulteEleve;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Trimestre;
use App\Services\ParentCompteService;
use Illuminate\Support\Facades\Auth;

/**
 * Espace personnel d'un élève connecté : emploi du temps, notes et bulletins.
 */
class EspaceEleveController extends Controller
{
    use ConsulteEleve;

    protected function espace(): string
    {
        return 'eleve';
    }

    protected function lienEspace(string $page, Eleve $eleve, array $params = []): string
    {
        return route('espace-eleve.' . $page, $params);
    }

    /**
     * @return array{0: Eleve, 1: Classe|null}
     */
    private function eleveConnecte(): array
    {
        $user = Auth::user();
        if (!$user->isEleve() || !$user->eleve) {
            abort(403, 'Cet espace est réservé aux élèves.');
        }

        $eleve = $user->eleve;

        return [$eleve, $this->classeDe($eleve)];
    }

    public function index()
    {
        [$eleve, $classe] = $this->eleveConnecte();

        // Comptes des parents, dans l'ordre père, mère, tuteur, avec leurs identifiants à transmettre
        $ordre = array_keys(ParentCompteService::LIENS);
        $comptesParents = $eleve->parents()->get()
            ->sortBy(fn ($parent) => array_search($parent->pivot->lien, $ordre, true))
            ->values();

        return $this->vueAccueil($eleve, $classe, ['comptesParents' => $comptesParents]);
    }

    public function devoirsMaison()
    {
        return $this->vueDevoirsMaison(...$this->eleveConnecte());
    }

    public function emploiDuTemps()
    {
        return $this->vueEmploiDuTemps(...$this->eleveConnecte());
    }

    public function notes()
    {
        return $this->vueNotes(...$this->eleveConnecte());
    }

    public function bulletin(Trimestre $trimestre)
    {
        [$eleve, $classe] = $this->eleveConnecte();

        return $this->reponseBulletin($eleve, $classe, $trimestre);
    }
}
