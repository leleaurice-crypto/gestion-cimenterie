<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Écrans des commissions : confirmation du mot de passe exigée (voir CommissionController).
 */
class ExigerCommissionsVisibles
{
    public function handle(Request $request, Closure $next)
    {
        // Compte sans accès aux commissions : l'espace n'existe pas pour lui.
        abort_unless(voit_commissions(), 404);

        if (! commissions_visibles()) {
            // Après confirmation, on revient sur l'écran (ou sur la liste pour une action envoyée).
            $retour = $request->isMethod('GET') ? $request->fullUrl() : route('commissions.index');

            return redirect()
                ->route('commissions.afficher', ['retour' => $retour])
                ->with('warning', 'Confirmez votre mot de passe pour accéder aux commissions.');
        }

        return $next($request);
    }
}
