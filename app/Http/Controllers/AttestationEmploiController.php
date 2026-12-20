<?php

namespace App\Http\Controllers;

use App\Services\Notifications\Notifiers\SalaireNotifier;
use App\Models\AttestationEmploi;
use App\Services\AttestationEmploiService;
use Illuminate\Http\Request;
use RuntimeException;

class AttestationEmploiController extends Controller
{
    public function __construct(private AttestationEmploiService $service)
    {
    }

    /**
     * Page "Mes attestations" : generation et historique.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($this->service->estEligible($user), 403);

        return view('attestations-emploi.index', [
            'attestations' => $user->attestationsEmploi()->latest('generated_at')->get(),
            'motifIndisponibilite' => $this->service->motifIndisponibilite(),
            'employe' => $this->service->resoudreEmploye($user),
        ]);
    }

    /**
     * Genere une nouvelle attestation et l'ouvre dans le navigateur.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($this->service->estEligible($user), 403);

        try {
            $attestation = $this->service->generer($user);
        } catch (RuntimeException $e) {
            return redirect()->route('attestations-emploi.index')
                ->with('notification', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        app(SalaireNotifier::class)->attestationGeneree($attestation, $user);

        return redirect()->route('attestations-emploi.index')
            ->with('notification', [
                'type' => 'success',
                'message' => "Attestation {$attestation->numero} générée.",
            ])
            ->with('attestation_ouverte', $attestation->id);
    }

    /**
     * Re-telecharge une attestation deja generee (proprietaire uniquement).
     */
    public function show(Request $request, AttestationEmploi $attestation)
    {
        abort_unless($attestation->user_id === $request->user()->id, 403);

        return $this->service->pdf($attestation)->stream($this->service->nomFichier($attestation));
    }

    /**
     * Page publique de verification atteinte via le QR code imprime sur l'attestation.
     */
    public function verifier(string $token)
    {
        $attestation = AttestationEmploi::where('token', $token)->first();

        return view('attestations-emploi.verifier', ['attestation' => $attestation]);
    }
}
