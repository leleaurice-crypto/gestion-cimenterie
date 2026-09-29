<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Un compte désactivé par l'administrateur est déconnecté à sa requête suivante.
 */
class VerifierCompteActif
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->actif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Ce compte a été désactivé. Contactez l\'administrateur.');
        }

        return $next($request);
    }
}
