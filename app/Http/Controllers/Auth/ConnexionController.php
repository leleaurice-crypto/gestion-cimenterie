<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConnexionController extends Controller
{
    public function create()
    {
        return view('auth.connexion');
    }

    public function store(Request $request)
    {
        $identifiants = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Adresse e-mail invalide.',
            'password.required' => 'Saisissez votre mot de passe.',
        ]);

        $cle = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($cle).' secondes.',
            ]);
        }

        if (! Auth::attempt($identifiants, $request->boolean('remember'))) {
            RateLimiter::hit($cle, 60);

            throw ValidationException::withMessages([
                'email' => 'Adresse e-mail ou mot de passe incorrect.',
            ]);
        }

        RateLimiter::clear($cle);

        if (! Auth::user()->actif) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Ce compte a été désactivé. Contactez l\'administrateur.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('accueil'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Vous êtes déconnecté.');
    }
}
