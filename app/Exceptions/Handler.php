<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Envoi trop lourd (souvent une photo de téléphone) : retour au formulaire
        // avec un message clair plutôt qu'une page d'erreur.
        $this->renderable(function (PostTooLargeException $e, $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return redirect()->back()->with('notification', [
                'type' => 'error',
                'message' => 'Le fichier envoyé est trop volumineux. Choisissez une photo plus légère (2 Mo maximum) puis réessayez.',
            ]);
        });
    }
}
