<?php

namespace App\Services;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class BulletinSalairePdfService
{
    /**
     * Genere et telecharge le bulletin de salaire d'un employe pour un mois donne.
     */
    public function download(array $data)
    {
        $data['school'] = $this->getSchoolSettings();

        $nomFichier = 'bulletin-salaire-' . Str::slug($data['label']) . '-' . $data['mois']->format('Y-m') . '.pdf';

        return Pdf::loadView('pdf.bulletin-salaire', $data)
            ->setPaper('a5')
            ->download($nomFichier);
    }

    /**
     * Recupere les parametres de l'etablissement pour les templates PDF
     */
    private function getSchoolSettings(): array
    {
        return [
            'name' => Setting::get('school_name', 'Mon Avenir'),
            'full_name' => Setting::get('school_full_name', 'Complexe Prive Laique Mon Avenir'),
            'type' => Setting::get('school_type', 'COMPLEXE SCOLAIRE'),
            'motto' => Setting::get('school_motto', 'Travail - Discipline - Succes'),
            'bp' => Setting::get('school_bp', 'BP: 68'),
            'city' => Setting::get('school_city', 'SOKODE'),
            'country' => Setting::get('school_country', 'TOGO'),
            'phone' => Setting::get('school_phone', ''),
            'email' => Setting::get('school_email', ''),
            'address' => Setting::getFullAddress(),
        ];
    }
}
