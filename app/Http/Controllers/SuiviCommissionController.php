<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Services\CompteCimenterie;

/**
 * Espace « Privés » (accessible après confirmation du mot de passe) : la caisse du commercial
 * et ses commissions. Rien n'est saisi ici : tout se déduit des paiements des clients et des BV.
 *
 * Le paiement d'un client couvre d'abord la part cimenterie de sa commande ; le surplus est
 * la commission encaissée. Garder ou déposer cette commission revient au montant des BV.
 */
class SuiviCommissionController extends Controller
{
    public function index(CompteCimenterie $compte)
    {
        $commandes = Commande::dePeriode($this->periodeCourante()->id)
            ->with(['client', 'semi', 'paiements'])
            ->get()
            ->filter(fn (Commande $c) => $c->commission_totale > 0)
            ->sortByDesc('id')
            ->values();

        $totaux = [
            'totale' => $commandes->sum('commission_totale'),
            'encaissee' => $commandes->sum(fn ($c) => $c->commission_encaissee),
            'restante' => $commandes->sum(fn ($c) => $c->reste_commission),
            'sacs' => $commandes->sum(fn ($c) => $c->quantite_totale),
        ];
        $totaux['pourcentage'] = self::pourcentage($totaux['encaissee'], $totaux['totale']);

        return view('commissions.index', [
            'commandes' => $commandes,
            'totaux' => $totaux,
            'caisse' => $compte->caisse(),
        ]);
    }

    public static function pourcentage($encaissee, $totale): int
    {
        return $totale > 0 ? (int) max(0, min(100, round($encaissee / $totale * 100))) : 0;
    }
}
