<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'civilite' => 'nullable|in:M,Mme',
        ]);

        // Un élève ne modifie que son mot de passe (son identité est gérée par le secrétariat)
        if (!$user->isEleve()) {
            $user->update($request->only(['nom', 'prenom', 'telephone', 'civilite']));
        }

        if ($request->filled('password')) {
            $request->validate([
                'current_password' => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);

            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Mot de passe actuel incorrect.']);
            }

            $user->update(['password' => $request->password]);
        }

        return redirect()->route('profile.edit')
            ->with('notification', ['type' => 'success', 'message' => 'Profil mis à jour avec succès']);
    }

    /**
     * Enregistre la signature personnelle (apposee sur les recus emis).
     */
    public function updateSignature(Request $request, SettingsService $settings)
    {
        $user = Auth::user();
        abort_unless($user->peutAvoirSignature(), 403);

        $request->validate([
            'signature' => 'required|image|mimes:png,jpg,jpeg|max:2048',
        ], [
            'signature.required' => 'Choisissez une image de signature.',
        ]);

        $settings->uploadSignatureUtilisateur($user, $request->file('signature'));

        return redirect()->route('profile.edit')
            ->with('notification', ['type' => 'success', 'message' => 'Signature enregistrée.']);
    }

    public function destroySignature(SettingsService $settings)
    {
        $user = Auth::user();
        abort_unless($user->peutAvoirSignature(), 403);

        $settings->supprimerSignatureUtilisateur($user);

        return redirect()->route('profile.edit')
            ->with('notification', ['type' => 'success', 'message' => 'Signature supprimée.']);
    }

    /**
     * Apercu de sa propre signature (fichier prive).
     */
    public function signature()
    {
        $user = Auth::user();
        abort_unless($user->peutAvoirSignature(), 403);

        $path = $user->signaturePath();
        abort_unless($path, 404);

        return response()->file($path, ['Cache-Control' => 'private, no-store']);
    }
}
