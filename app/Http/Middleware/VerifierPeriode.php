<?php

namespace App\Http\Middleware;

use App\Models\Periode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/**
 * Garantit qu'une période de travail est choisie et la rend
 * disponible partout : $request->attributes->get('periode') côté
 * contrôleur et $periodeActive dans toutes les vues.
 */
class VerifierPeriode
{
    public function handle(Request $request, Closure $next)
    {
        $periode = Periode::find(session('periode_id'));

        if (! $periode) {
            session()->forget('periode_id');

            return redirect()->route('accueil')
                ->with('info', 'Choisissez d\'abord une période de travail.');
        }

        $request->attributes->set('periode', $periode);
        View::share('periodeActive', $periode);

        return $next($request);
    }
}
