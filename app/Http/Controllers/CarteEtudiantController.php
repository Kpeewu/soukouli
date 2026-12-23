<?php

namespace App\Http\Controllers;

use App\Services\CarteEtudiantService;

class CarteEtudiantController extends Controller
{
    /**
     * Page publique atteinte via le QR code imprime au dos de la carte scolaire.
     */
    public function verifier(string $token, CarteEtudiantService $service)
    {
        $carte = $service->resoudre($token);

        return view('cartes.verifier', [
            'eleve' => $carte['eleve'] ?? null,
            'annee' => $carte['annee'] ?? null,
            'statut' => $carte ? $service->statut($carte['eleve'], $carte['annee']) : null,
            'classe' => $carte
                ? $carte['eleve']->classes()
                    ->whereHas('promotion', fn ($q) => $q->where('annee_scolaire_id', $carte['annee']->id))
                    ->first()
                : null,
        ]);
    }
}
