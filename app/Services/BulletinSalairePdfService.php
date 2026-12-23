<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\PdfAssets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class BulletinSalairePdfService
{
    /**
     * Genere et telecharge le bulletin de salaire d'un employe pour un mois donne.
     * Le bulletin porte le cachet et la signature de la personne qui l'imprime.
     */
    public function download(array $data)
    {
        $data['school'] = Setting::schoolInfo();
        $data['logo'] = PdfAssets::logo();
        $data['cachet'] = PdfAssets::cachet();
        $data['signature'] = PdfAssets::signature($data['imprimePar'] ?? null);

        $nomFichier = 'bulletin-salaire-' . Str::slug($data['label']) . '-' . $data['mois']->format('Y-m') . '.pdf';

        return Pdf::loadView('pdf.bulletin-salaire', $data)
            ->setPaper('a4')
            ->download($nomFichier);
    }
}
