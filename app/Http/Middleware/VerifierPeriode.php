<?php

namespace App\Http\Middleware;

use App\Models\Periode;
use Closure;
use Illuminate\Http\Request;

class VerifierPeriode
{
    public function handle(Request $request, Closure $next)
    {
        $periode = Periode::find(session('periode_id'));

        if (! $periode) {
            session()->forget('periode_id');

            return redirect()
                ->route('accueil')
                ->with('warning', 'Choisissez d\'abord une période de travail.');
        }

        $request->attributes->set('periodeCourante', $periode);

        return $next($request);
    }
}
