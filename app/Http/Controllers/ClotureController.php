<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use App\Services\ClotureService;
use Illuminate\Http\Request;

/**
 * Réouverture d'un mois clôturé (administrateur, mot de passe confirmé)
 * et nouvelle clôture d'un mois rouvert.
 */
class ClotureController extends Controller
{
    public function rouvrir(Request $request, Periode $periode, ClotureService $clotures)
    {
        $request->validate(
            ['password' => ['required', 'current_password']],
            [
                'password.required' => 'Saisissez votre mot de passe pour rouvrir le mois.',
                'password.current_password' => 'Mot de passe incorrect.',
            ]
        );

        abort_unless($clotures->estCloturee($periode), 404);

        $clotures->rouvrir($periode);

        return redirect()
            ->route('dashboard')
            ->with('success', "{$periode->libelle} est rouvert : les modifications sont de nouveau possibles. "
                .'Pensez à le clôturer de nouveau une fois les corrections faites.');
    }

    public function cloturer(Periode $periode, ClotureService $clotures)
    {
        if (! $clotures->cloturer($periode)) {
            return back()->with('error', "{$periode->libelle} ne peut pas encore être clôturé : le mois doit être terminé, "
                .'tout doit être encaissé et toutes les commissions prélevées.');
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "{$periode->libelle} est clôturé.");
    }
}
