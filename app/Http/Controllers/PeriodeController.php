<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use Illuminate\Http\Request;

class PeriodeController extends Controller
{
    public function choisir(Request $request, Periode $periode)
    {
        session(['periode_id' => $periode->id]);

        // Les flèches « mois précédent / suivant » gardent la même page
        $retour = $request->query('retour');

        if (in_array($retour, ['dashboard', 'semis.index', 'commandes.index', 'paiements.index'], true)) {
            return redirect()->route($retour);
        }

        return redirect()->route('dashboard');
    }

    public function naviguer(Request $request, Periode $periode, string $sens)
    {
        $cible = $sens === 'precedente' ? $periode->precedente() : $periode->suivante();

        return $this->choisir($request, $cible);
    }

    public function ajouterAnnee()
    {
        $annee = ((int) Periode::max('annee') ?: (int) now()->year) + 1;

        Periode::creerAnnee($annee);

        return redirect()->route('accueil')
            ->with('success', "Les 12 mois de l'année $annee ont été créés.");
    }
}
