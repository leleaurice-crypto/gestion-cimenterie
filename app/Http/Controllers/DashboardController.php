<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Semi;

class DashboardController extends Controller
{
public function index()
{
    $periodeId = session('periode_id');


    $semis = Semi::where('periode_id', $periodeId)
        ->get();


    $commandes = Commande::whereIn(
        'semi_id',
        $semis->pluck('id')
    )
    ->with([
        'client',
        'paiements'
    ])
    ->get();



    $nombreSemis = $semis->count();


    $nombreCommandes = $commandes->count();


    $nombreClients = $commandes
        ->pluck('client_id')
        ->unique()
        ->count();



    $quantiteCiment = $commandes->sum(function($commande){

        return ($commande->quantite32 ?? 0)
        +
        ($commande->quantite42 ?? 0);

    });



    $chiffreAffaire = $commandes->sum('montant_total');


    $montantPaye = $commandes->sum(function($commande){

        return $commande->total_paye;

    });


    $resteAPayer = $commandes->sum(function($commande){

        return $commande->reste_a_payer;

    });



    $commissionTotale = $commandes->sum('commission_totale');


    $commissionPrelevee = $commandes->sum(function($commande){

        return $commande->commission_prelevee;

    });



    $montantBanque = $montantPaye - $commissionPrelevee;



    $payees = $commandes->filter(function($commande){

        return $commande->reste_a_payer <= 0;

    })->count();



    $partielles = $commandes->filter(function($commande){

        return $commande->total_paye > 0 
        && $commande->reste_a_payer > 0;

    })->count();



    $impayees = $commandes->filter(function($commande){

        return $commande->total_paye == 0;

    })->count();



    return view('dashboard', compact(

        'nombreSemis',
        'nombreCommandes',
        'nombreClients',
        'quantiteCiment',

        'chiffreAffaire',
        'montantPaye',
        'resteAPayer',

        'commissionTotale',
        'commissionPrelevee',
        'montantBanque',

        'payees',
        'partielles',
        'impayees'

    ));
}
}