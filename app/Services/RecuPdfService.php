<?php

namespace App\Services;

use App\Models\Recu;
use App\Models\Setting;
use App\Support\PdfAssets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class RecuPdfService
{
    /**
     * Genere le PDF d'un recu
     */
    public function generer(Recu $recu): string
    {
        $path = storage_path('app/recus/' . $recu->numero . '.pdf');

        $this->build($recu)->save($path);

        return $path;
    }

    /**
     * Telecharge directement le PDF du recu
     */
    public function download(Recu $recu)
    {
        return $this->build($recu)->download($recu->numero . '.pdf');
    }

    /**
     * Affiche le PDF dans le navigateur
     */
    public function render(Recu $recu)
    {
        return $this->build($recu)->stream($recu->numero . '.pdf');
    }

    private function build(Recu $recu)
    {
        $recu->load([
            'paiement.eleve.classes.promotion.cycle',
            'paiement.configurationFrais.typeFrais',
            'paiement.tranche',
            'comptable',
        ]);

        $urlVerification = route('recus.verifier', $recu->assurerToken());

        return Pdf::loadView('pdf.recu', [
                'recu' => $recu,
                'paiement' => $recu->paiement,
                'eleve' => $recu->paiement->eleve,
                'comptable' => $recu->comptable,
                'imprime_par' => Auth::user(),
                'school' => Setting::schoolInfo(),
                'logo' => PdfAssets::logo(),
                'cachet' => PdfAssets::cachet(),
                'signature' => PdfAssets::signature($recu->comptable),
                'qrCode' => PdfAssets::qrCode($urlVerification, 200),
                'urlVerification' => $urlVerification,
                'montantEnLettres' => $this->enLettres((int) round($recu->paiement->montant)),
            ])
            ->setPaper('a5');
    }

    private function enLettres(int $montant): ?string
    {
        if (!class_exists(\NumberFormatter::class)) {
            return null;
        }

        $texte = (new \NumberFormatter('fr', \NumberFormatter::SPELLOUT))->format($montant);

        return $texte === false ? null : $texte;
    }
}
