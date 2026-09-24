<?php

namespace App\Http\Controllers;

use App\Models\Commande;

class DashboardController extends Controller
{
    public function index()
    {
        $periode = $this->periode();

        $commandes = Commande::pourPeriode($periode->id)
            ->with(['client', 'semi', 'paiements'])
            ->get();

        $totaux = [
            'semis' => $periode->semis()->count(),
            'commandes' => $commandes->count(),
            'clients' => $commandes->pluck('client_id')->unique()->count(),

            'sacs32' => $commandes->sum(fn ($c) => $c->ciment32 ? (int) $c->quantite32 : 0),
            'sacs42' => $commandes->sum(fn ($c) => $c->ciment42 ? (int) $c->quantite42 : 0),
            'sacs' => $commandes->sum('quantite_totale'),

            'chiffre_affaires' => $commandes->sum('montant_total'),
            'paye' => $commandes->sum('total_paye'),
            'reste' => $commandes->sum('reste_a_payer'),

            'commission' => $commandes->sum('commission_totale'),
            'commission_prelevee' => $commandes->sum('commission_prelevee'),
            'reste_commission' => $commandes->sum('reste_commission'),

            'banque' => $commandes->sum('montant_banque'),
        ];

        $statuts = $commandes->countBy('statut');

        // Les clients qui doivent encore de l'argent, du plus gros au plus petit
        $debiteurs = $commandes
            ->filter(fn ($c) => $c->reste_a_payer > 0)
            ->sortByDesc('reste_a_payer')
            ->take(8);

        return view('dashboard', compact('periode', 'totaux', 'statuts', 'debiteurs'));
    }
}
