<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\Services\Notifications\Notifiers\CompteNotifier;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('nocache')->only('showLoginForm');
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function username()
    {
        return 'username';
    }

    /**
     * Après connexion : rappel si l'utilisateur garde le mot de passe par défaut (I4).
     */
    protected function authenticated(Request $request, $user)
    {
        app(CompteNotifier::class)->verifierMotDePasseParDefaut($user, (string) $request->input('password'));
    }
}
