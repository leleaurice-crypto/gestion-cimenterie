<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function create(Commande $commande)
    {
        return view('paiements.create', compact('commande'));
    }
    
    public function store(Request $request)
{
    $commande = Commande::findOrFail($request->commande_id);

    // Vérifier le reste à payer
    if ($request->montant_paye > $commande->reste_a_payer) {
        return back()
            ->withInput()
            ->with('error', 'Le montant payé dépasse le reste à payer.');
    }

    // Vérifier le reste de commission
    if ($request->commission_prelevee > $commande->reste_commission) {
        return back()
            ->withInput()
            ->with('error', 'La commission dépasse le reste disponible.');
    }

    Paiement::create([
        'commande_id' => $request->commande_id,
        'montant_paye' => $request->montant_paye,
        'commission_prelevee' => $request->commission_prelevee,
        'date_paiement' => $request->date_paiement,
        'observation' => $request->observation
    ]);

    return redirect('/commandes')
        ->with('success', 'Paiement enregistré avec succès.');
}

    public function edit(Paiement $paiement)
    {
        return view('paiements.edit', compact('paiement'));
    }

    public function update(Request $request, Paiement $paiement)
{
    $request->validate([
        'montant_paye' => 'required|numeric|min:0',
        'commission_prelevee' => 'required|numeric|min:0',
    ]);

    $commande = $paiement->commande;

    $ancienMontant = $paiement->montant_paye;
    $ancienneCommission = $paiement->commission_prelevee;

    $resteDisponible = $commande->reste_a_payer + $ancienMontant;
    $commissionDisponible = $commande->reste_commission + $ancienneCommission;

    if ($request->montant_paye > $resteDisponible) {
        return back()
            ->withInput()
            ->with('error', 'Le montant payé dépasse le reste à payer.');
    }

    if ($request->commission_prelevee > $commissionDisponible) {
        return back()
            ->withInput()
            ->with('error', 'La commission dépasse le reste disponible.');
    }

    $paiement->update([
        'montant_paye' => $request->montant_paye,
        'commission_prelevee' => $request->commission_prelevee,
        'date_paiement' => $request->date_paiement,
        'observation' => $request->observation,
    ]);

    return redirect('/commandes/' . $paiement->commande_id)
        ->with('success', 'Paiement modifié avec succès.');
}

    public function destroy(Paiement $paiement)
    {
        $commandeId = $paiement->commande_id;

        $paiement->delete();

        return redirect('/commandes/' . $commandeId)
            ->with('success', 'Paiement supprimé avec succès.');
    }
}