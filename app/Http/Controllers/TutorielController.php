<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mode tutoriel : activation / désactivation et mémorisation des pages déjà guidées.
 */
class TutorielController extends Controller
{
    public function activer(Request $request): JsonResponse
    {
        $request->user()->forceFill([
            'tutoriel_actif' => true,
            'tutoriel_pages_vues' => [],
        ])->save();

        return response()->json(['actif' => true]);
    }

    public function desactiver(Request $request): JsonResponse
    {
        $request->user()->forceFill(['tutoriel_actif' => false])->save();

        return response()->json(['actif' => false]);
    }

    public function vu(Request $request): JsonResponse
    {
        $page = (string) $request->validate(['page' => ['required', 'string', 'max:150']])['page'];

        $user = $request->user();
        $pages = $user->tutoriel_pages_vues ?? [];

        if (!in_array($page, $pages, true)) {
            $pages[] = $page;
            $user->forceFill(['tutoriel_pages_vues' => array_values($pages)])->save();
        }

        return response()->json(['ok' => true]);
    }
}
