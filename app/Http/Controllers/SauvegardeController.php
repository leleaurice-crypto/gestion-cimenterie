<?php

namespace App\Http\Controllers;

use App\Services\Sauvegarde;

/**
 * Sauvegardes Excel de toutes les données (administrateur) : une automatique par mois,
 * d'autres à la demande.
 */
class SauvegardeController extends Controller
{
    public function index(Sauvegarde $sauvegarde)
    {
        $sauvegarde->mensuelle();

        return view('sauvegardes.index', ['sauvegardes' => $sauvegarde->liste()]);
    }

    public function store(Sauvegarde $sauvegarde)
    {
        $nom = $sauvegarde->maintenant();

        return redirect()
            ->route('sauvegardes.index')
            ->with('success', "Sauvegarde « {$nom} » créée.");
    }

    public function show(string $nom, Sauvegarde $sauvegarde)
    {
        $chemin = $sauvegarde->chemin($nom);

        abort_unless($chemin, 404);

        return response()->download($chemin, $nom);
    }
}
