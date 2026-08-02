<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Semi;
use App\Models\Commande;
use Illuminate\Http\Request;

class CommandeController extends Controller
{

public function index()
{
    $periodeId = session('periode_id');

    $commandes = Commande::whereHas('semi', function ($query) use ($periodeId) {

        $query->where('periode_id', $periodeId);

    })
    ->with([
        'client',
        'semi',
        'paiements'
    ])
    ->get();


    $totalCommandes = $commandes->count();


    $totalVentes = $commandes->sum('montant_total');


    $totalPaye = $commandes->sum(function($commande){

        return $commande->total_paye;

    });


    $resteGlobal = $commandes->sum(function($commande){

        return $commande->reste_a_payer;

    });


    $totalCommission = $commandes->sum('commission_totale');


    $commissionPrelevee = $commandes->sum(function($commande){

        return $commande->commission_prelevee;

    });


    $resteCommission = $commandes->sum(function($commande){

        return $commande->reste_commission;

    });


    $montantBanque = $totalPaye - $commissionPrelevee;


    return view('commandes.index', compact(
        'commandes',
        'totalCommandes',
        'totalVentes',
        'totalPaye',
        'resteGlobal',
        'totalCommission',
        'commissionPrelevee',
        'resteCommission',
        'montantBanque'
    ));
}


    public function create()
    {
        $clients = Client::all();
        $periodeId = session('periode_id');
        $semis = Semi::where('periode_id', $periodeId)->get();
        return view('commandes.create', compact('clients', 'semis'));
    }



    public function store(Request $request)
    {

        // Montant ciment 32.5
        $montant32 = 0;

        if ($request->has('ciment32')) {

            $montant32 = ($request->quantite32 ?? 0)
                       * ($request->prix32 ?? 0);

        }



        // Montant ciment 42.5
        $montant42 = 0;

        if ($request->has('ciment42')) {

            $montant42 = ($request->quantite42 ?? 0)
                       * ($request->prix42 ?? 0);

        }



        // Montant total commande
        $montantTotal = $montant32 + $montant42;



        // Quantité totale pour calcul commission
        $quantiteTotale = ($request->quantite32 ?? 0)
                        + ($request->quantite42 ?? 0);



        // Commission totale
        $commissionTotale = $quantiteTotale 
                          * $request->prix_commission;



        Commande::create([

            'semi_id' => $request->semi_id,

            'client_id' => $request->client_id,


            'ciment32' => $request->has('ciment32'),

            'quantite32' => $request->quantite32,

            'prix32' => $request->prix32,


            'ciment42' => $request->has('ciment42'),

            'quantite42' => $request->quantite42,

            'prix42' => $request->prix42,


            'prix_commission' => $request->prix_commission,


            'montant_total' => $montantTotal,

            'commission_totale' => $commissionTotale

        ]);


        return redirect('/commandes');

    }




    public function show(Commande $commande)
    {

        $commande->load([

            'client',

            'semi',

            'paiements'

        ]);


        return view('commandes.show', compact('commande'));

    }

    public function edit(Commande $commande)
    {
        $clients = Client::all();
        $semis = Semi::all();

        return view('commandes.edit', compact(
            'commande',
            'clients',
            'semis'
        ));
    }

    public function update(Request $request, Commande $commande)
    {

        $montant32 = 0;

        if($request->has('ciment32')){

            $montant32 = ($request->quantite32 ?? 0)
                        * ($request->prix32 ?? 0);

        }


        $montant42 = 0;

        if($request->has('ciment42')){

            $montant42 = ($request->quantite42 ?? 0)
                        * ($request->prix42 ?? 0);

        }


        $montantTotal = $montant32 + $montant42;


        $quantiteTotale = ($request->quantite32 ?? 0)
                        + ($request->quantite42 ?? 0);


        $commissionTotale = $quantiteTotale 
                        * $request->prix_commission;



        $commande->update([


            'semi_id' => $request->semi_id,

            'client_id' => $request->client_id,


            'ciment32' => $request->has('ciment32'),

            'quantite32' => $request->quantite32,

            'prix32' => $request->prix32,


            'ciment42' => $request->has('ciment42'),

            'quantite42' => $request->quantite42,

            'prix42' => $request->prix42,


            'prix_commission' => $request->prix_commission,


            'montant_total' => $montantTotal,

            'commission_totale' => $commissionTotale

        ]);


        return redirect('/commandes');

    }

    public function destroy(Commande $commande)
    {

        // Suppression des paiements liés
        $commande->paiements()->delete();


        // Suppression de la commande
        $commande->delete();


        return redirect('/commandes');

    }

}