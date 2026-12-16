<?php

namespace App\Http\Controllers;

use App\Models\Cycle;
use App\Models\Specialisation;
use Illuminate\Http\Request;

class SpecialisationController extends Controller
{
    /**
     * Ajoute une serie/filiere a un cycle.
     */
    public function store(Request $request, Cycle $cycle)
    {
        $request->validate([
            'nom' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
        ]);

        $nom = trim($request->nom);

        if (Specialisation::where('cycle_id', $cycle->id)->where('nom', $nom)->exists()) {
            return redirect()->route('cycles.edit', $cycle)
                ->with('notification', ['type' => 'error', 'message' => "La série/filière \"$nom\" existe déjà pour ce cycle."]);
        }

        $maxOrdre = Specialisation::where('cycle_id', $cycle->id)->max('ordre') ?? 0;

        Specialisation::create([
            'nom' => $nom,
            'description' => $request->description,
            'ordre' => $maxOrdre + 1,
            'cycle_id' => $cycle->id,
        ]);

        return redirect()->route('cycles.edit', $cycle)
            ->with('notification', ['type' => 'success', 'message' => "\"$nom\" ajoutée avec succès"]);
    }

    /**
     * Renomme/modifie une serie/filiere existante.
     */
    public function update(Request $request, Specialisation $specialisation)
    {
        $request->validate([
            'nom' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
        ]);

        $nom = trim($request->nom);

        $existeDeja = Specialisation::where('cycle_id', $specialisation->cycle_id)
            ->where('nom', $nom)
            ->where('id', '!=', $specialisation->id)
            ->exists();

        if ($existeDeja) {
            return redirect()->route('cycles.edit', $specialisation->cycle)
                ->with('notification', ['type' => 'error', 'message' => "La série/filière \"$nom\" existe déjà pour ce cycle."]);
        }

        $specialisation->update([
            'nom' => $nom,
            'description' => $request->description,
        ]);

        return redirect()->route('cycles.edit', $specialisation->cycle)
            ->with('notification', ['type' => 'success', 'message' => 'Modifiée avec succès']);
    }

    /**
     * Supprime une serie/filiere, sauf si des promotions y sont encore rattachees.
     */
    public function destroy(Specialisation $specialisation)
    {
        $cycle = $specialisation->cycle;

        if ($specialisation->promotions()->exists()) {
            return redirect()->route('cycles.edit', $cycle)
                ->with('notification', [
                    'type' => 'danger',
                    'message' => 'Impossible de supprimer "' . $specialisation->nom . '" car des niveaux y sont rattachés.'
                ]);
        }

        $specialisation->delete();

        return redirect()->route('cycles.edit', $cycle)
            ->with('notification', ['type' => 'success', 'message' => 'Supprimée avec succès']);
    }

    /**
     * Met a jour l'ordre d'affichage des series/filieres d'un cycle.
     */
    public function reorder(Request $request, Cycle $cycle)
    {
        $request->validate([
            'specialisation_ids' => 'required|array',
            'specialisation_ids.*' => 'required|string',
        ]);

        $specialisationsParHashid = $cycle->specialisations()->get()->keyBy->hashid;

        foreach ($request->specialisation_ids as $index => $hashid) {
            $specialisationsParHashid->get($hashid)?->update(['ordre' => $index + 1]);
        }

        return redirect()->route('cycles.edit', $cycle)
            ->with('notification', ['type' => 'success', 'message' => 'Ordre mis à jour avec succès']);
    }
}
