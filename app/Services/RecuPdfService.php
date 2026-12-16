<?php

namespace App\Services;

use App\Models\Recu;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class RecuPdfService
{
    /**
     * Genere le PDF d'un recu
     */
    public function generer(Recu $recu): string
    {
        $recu->load([
            'paiement.eleve.classes.promotion',
            'paiement.configurationFrais.typeFrais',
            'paiement.tranche',
            'comptable'
        ]);

        $path = storage_path('app/recus/' . $recu->numero . '.pdf');

        Pdf::loadView('pdf.recu', [
                'recu' => $recu,
                'paiement' => $recu->paiement,
                'eleve' => $recu->paiement->eleve,
                'comptable' => $recu->comptable,
                'imprime_par' => Auth::user(),
                'school' => $this->getSchoolSettings(),
            ])
            ->setPaper('a5')
            ->save($path);

        return $path;
    }

    /**
     * Telecharge directement le PDF du recu
     */
    public function download(Recu $recu)
    {
        $recu->load([
            'paiement.eleve.classes.promotion',
            'paiement.configurationFrais.typeFrais',
            'paiement.tranche',
            'comptable'
        ]);

        return Pdf::loadView('pdf.recu', [
                'recu' => $recu,
                'paiement' => $recu->paiement,
                'eleve' => $recu->paiement->eleve,
                'comptable' => $recu->comptable,
                'imprime_par' => Auth::user(),
                'school' => $this->getSchoolSettings(),
            ])
            ->setPaper('a5')
            ->download($recu->numero . '.pdf');
    }

    /**
     * Affiche le PDF dans le navigateur
     */
    public function render(Recu $recu)
    {
        $recu->load([
            'paiement.eleve.classes.promotion',
            'paiement.configurationFrais.typeFrais',
            'paiement.tranche',
            'comptable'
        ]);

        return Pdf::loadView('pdf.recu', [
                'recu' => $recu,
                'paiement' => $recu->paiement,
                'eleve' => $recu->paiement->eleve,
                'comptable' => $recu->comptable,
                'imprime_par' => Auth::user(),
                'school' => $this->getSchoolSettings(),
            ])
            ->setPaper('a5')
            ->stream($recu->numero . '.pdf');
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
