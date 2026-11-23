<?php

namespace App\Http\Middleware;

use App\Models\Periode;
use Closure;
use Illuminate\Http\Request;

/**
 * Période de travail : celle choisie dans la session, sinon le mois en cours
 * (ses 12 mois sont créés au besoin), pour ouvrir directement le tableau de bord.
 */
class VerifierPeriode
{
    public function handle(Request $request, Closure $next)
    {
        $periode = Periode::find(session('periode_id')) ?? $this->moisEnCours();

        session(['periode_id' => $periode->id]);
        $request->attributes->set('periodeCourante', $periode);

        return $next($request);
    }

    private function moisEnCours(): Periode
    {
        $periode = Periode::where('annee', now()->year)->where('mois', now()->month)->first();

        if (! $periode) {
            Periode::creerAnnee(now()->year);
            $periode = Periode::where('annee', now()->year)->where('mois', now()->month)->firstOrFail();
        }

        return $periode;
    }
}
