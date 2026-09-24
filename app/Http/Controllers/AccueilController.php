<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Periode;

class AccueilController extends Controller
{
    public function index()
    {
        // L'année en cours est toujours disponible, sans seeder à lancer
        Periode::creerAnnee((int) now()->year);

        $periodes = Periode::orderByDesc('annee')
            ->orderBy('mois')
            ->withCount('semis')
            ->get();

        // Résumé de chaque mois : nombre de commandes et chiffre d'affaires
        $resumes = Commande::query()
            ->join('semis', 'semis.id', '=', 'commandes.semi_id')
            ->selectRaw('semis.periode_id, COUNT(*) as nombre, SUM(commandes.montant_total) as chiffre')
            ->groupBy('semis.periode_id')
            ->get()
            ->keyBy('periode_id');

        return view('accueil', [
            'periodes' => $periodes->groupBy('annee'),
            'resumes' => $resumes,
            'periodeActiveId' => session('periode_id'),
        ]);
    }
}
