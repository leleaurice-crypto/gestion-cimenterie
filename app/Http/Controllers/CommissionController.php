<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Espace « Privés » (rapport des commissions) : ouvert quelques minutes après une nouvelle
 * saisie du mot de passe, pour un compte qui voit les commissions.
 */
class CommissionController extends Controller
{
    public const DUREE_MINUTES = 5;

    public function create(Request $request)
    {
        abort_unless(voit_commissions(), 404);

        return view('commissions.deverrouiller', [
            'retour' => $this->retour($request->query('retour')),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(voit_commissions(), 404);

        $request->validate(
            ['password' => ['required', 'current_password']],
            [
                'password.required' => 'Saisissez votre mot de passe.',
                'password.current_password' => 'Mot de passe incorrect.',
            ]
        );

        session(['commissions.visibles_jusqua' => now()->addMinutes(self::DUREE_MINUTES)->timestamp]);

        return redirect($this->retour($request->input('retour')))
            ->with('success', 'Espace Privés ouvert pour '.self::DUREE_MINUTES.' minutes.');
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
            ->with('success', 'Espace Privés fermé.');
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
