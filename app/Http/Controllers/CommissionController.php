<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Affichage des commissions : masquées par défaut, visibles quelques minutes
 * après une nouvelle saisie du mot de passe.
 */
class CommissionController extends Controller
{
    public const DUREE_MINUTES = 5;

    public function create(Request $request)
    {
        return view('commissions.deverrouiller', [
            'retour' => $this->retour($request->query('retour')),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(
            ['password' => ['required', 'current_password']],
            [
                'password.required' => 'Saisissez votre mot de passe.',
                'password.current_password' => 'Mot de passe incorrect.',
            ]
        );

        session(['commissions.visibles_jusqua' => now()->addMinutes(self::DUREE_MINUTES)->timestamp]);

        return redirect($this->retour($request->input('retour')))
            ->with('success', 'Commissions affichées pendant '.self::DUREE_MINUTES.' minutes.');
    }

    public function destroy(Request $request)
    {
        session()->forget('commissions.visibles_jusqua');

        $retour = $this->retour($request->input('retour'));

        // Le suivi des commissions n'est plus accessible une fois masqué.
        if (str_starts_with($retour, route('commissions.index'))) {
            $retour = route('accueil');
        }

        return redirect($retour)
            ->with('success', 'Commissions masquées.');
    }

    /**
     * On ne revient que vers une page interne à l'application.
     */
    private function retour($url): string
    {
        return is_string($url) && str_starts_with($url, url('/')) && ! str_contains($url, '/commissions/afficher') && ! str_contains($url, '/commissions/masquer')
            ? $url
            : route('accueil');
    }
}
