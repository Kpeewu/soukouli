<?php

namespace App\Http\Controllers;

use App\Models\GrilleHoraireNiveau;
use App\Models\Promotion;
use App\Traits\FiltersByCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GrilleHoraireNiveauController extends Controller
{
    use FiltersByCycle;

    /**
     * Seuls les directeurs de cycle (pas le directeur general) et les secretaires
     * (de cycle ou secretaire general) peuvent configurer la grille horaire d'un niveau -
     * memes droits que la gestion des cours (CoursController/EmploiDuTempsController).
     */
    private function authorizeManageGrilleHoraire(Promotion $promotion): void
    {
        $this->authorizeAccessPromotion($promotion);

        if (!$this->canManageGrilleHoraire()) {
            abort(403, 'Seuls les directeurs de cycle et les secrétaires peuvent configurer la grille horaire.');
        }
    }

    private function canManageGrilleHoraire(): bool
    {
        $user = Auth::user();
        $isDirecteurCycle = $user->isDirecteur() && !$user->hasRole('directeur_general');

        return $isDirecteurCycle || $user->isSecretaire();
    }

    /**
     * Page "Configuration des grilles horaires" : navigation a plat (cycle > niveau),
     * avec un badge "configuree / non configuree" par niveau.
     */
    public function overview()
    {
        $grillesConfigurees = GrilleHoraireNiveau::all()
            ->map(fn (GrilleHoraireNiveau $grille) => $grille->cycle_id . '-' . $grille->niveau)
            ->flip();

        return view('grille_horaire.overview', ['grillesConfigurees' => $grillesConfigurees]);
    }

    public function edit(Promotion $promotion)
    {
        $this->authorizeAccessPromotion($promotion);

        $promotion->loadMissing('cycle');
        $grille = GrilleHoraireNiveau::pourPromotion($promotion);

        $data = [
            'promotion' => $promotion,
            'grille' => $grille,
            'pauses' => $grille ? $grille->pauses : collect(),
            'canManage' => $this->canManageGrilleHoraire(),
        ];

        return view('grille_horaire.edit', $data);
    }

    public function update(Request $request, Promotion $promotion)
    {
        $this->authorizeManageGrilleHoraire($promotion);

        if (!$promotion->cycle_id) {
            abort(422, "Ce niveau n'est rattaché à aucun cycle.");
        }

        $validated = $request->validate([
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'duree_creneau_minutes' => 'required|integer|min:5|max:240',
            'pauses' => 'nullable|array',
            'pauses.*.nom' => 'nullable|string|max:100',
            'pauses.*.heure_debut' => 'required|date_format:H:i',
            'pauses.*.duree_minutes' => 'required|integer|min:1|max:180',
        ]);

        $pauses = collect($validated['pauses'] ?? [])->sortBy('heure_debut')->values();

        $precedenteFin = null;
        foreach ($pauses as $pause) {
            $debut = $this->versMinutes($pause['heure_debut']);
            $fin = $debut + (int) $pause['duree_minutes'];

            if ($debut < $this->versMinutes($validated['heure_debut']) || $fin > $this->versMinutes($validated['heure_fin'])) {
                return back()->withInput()->with('notification', ['type' => 'error', 'message' => 'Une pause doit être comprise dans la plage d\'enseignement de la journée.']);
            }

            if ($precedenteFin !== null && $debut < $precedenteFin) {
                return back()->withInput()->with('notification', ['type' => 'error', 'message' => 'Les pauses ne doivent pas se chevaucher.']);
            }

            $precedenteFin = $fin;
        }

        $grille = GrilleHoraireNiveau::updateOrCreate(
            ['cycle_id' => $promotion->cycle_id, 'niveau' => $promotion->nom],
            [
                'heure_debut' => $validated['heure_debut'],
                'heure_fin' => $validated['heure_fin'],
                'duree_creneau_minutes' => $validated['duree_creneau_minutes'],
            ]
        );

        $grille->pauses()->delete();

        foreach ($pauses as $pause) {
            $grille->pauses()->create($pause);
        }

        return redirect()->route('grille_horaire.edit', $promotion)->with('notification', ['type' => 'success', 'message' => 'Grille horaire mise à jour']);
    }

    private function versMinutes(string $heure): int
    {
        [$h, $m] = array_pad(explode(':', $heure), 2, 0);

        return ((int) $h) * 60 + (int) $m;
    }
}
