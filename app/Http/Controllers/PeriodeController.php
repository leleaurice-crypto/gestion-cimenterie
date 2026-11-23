<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use Illuminate\Http\Request;

class PeriodeController extends Controller
{
    /**
     * Page d'accueil : choix de la période de travail.
     */
    public function index()
    {
        $periodes = Periode::withCount('semis')
            ->orderByDesc('annee')
            ->orderBy('mois')
            ->get()
            ->groupBy('annee');

        $anneeSuivante = ($periodes->keys()->max() ?? now()->year - 1) + 1;
        $periodeActive = Periode::find(session('periode_id'));

        // Mois clôturés du commercial connecté (cadenas sur la tuile).
        $clotures = \App\Models\Cloture::where('statut', \App\Models\Cloture::CLOTUREE)->pluck('periode_id')->flip();

        return view('periodes.index', compact('periodes', 'anneeSuivante', 'periodeActive', 'clotures'));
    }

    public function choisir(Request $request)
    {
        $validated = $request->validate(
            ['periode_id' => ['required', 'integer', 'exists:periodes,id']],
            ['periode_id.*' => 'Période invalide.']
        );

        $periode = Periode::findOrFail($validated['periode_id']);

        session(['periode_id' => $periode->id]);

        $destination = $request->input('redirect');

        // On ne redirige que vers une URL interne à l'application.
        if (is_string($destination) && str_starts_with($destination, url('/')) && ! str_contains($destination, '/periodes')) {
            return redirect($destination)->with('success', "Période active : {$periode->libelle}.");
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Période active : {$periode->libelle}.");
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            ['annee' => ['required', 'integer', 'min:2000', 'max:2100']],
            ['annee.*' => 'Indiquez une année valide (entre 2000 et 2100).']
        );

        $crees = Periode::creerAnnee((int) $validated['annee']);

        return redirect()
            ->route('periodes.index')
            ->with(
                $crees > 0 ? 'success' : 'info',
                $crees > 0
                    ? "{$crees} période(s) créée(s) pour {$validated['annee']}."
                    : "Toutes les périodes de {$validated['annee']} existent déjà."
            );
    }
}
