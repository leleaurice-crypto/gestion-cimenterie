<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;

class PaiementController extends Controller
{
    public function index()
    {
        $paiements = Paiement::whereHas('commande', fn ($q) => $q->pourPeriode($this->periode()->id))
            ->with(['commande.client', 'commande.semi'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get();

        $totaux = [
            'paye' => $paiements->sum('montant_paye'),
            'commission' => $paiements->sum('commission_prelevee'),
            'banque' => $paiements->sum('montant_banque'),
        ];

        return view('paiements.index', compact('paiements', 'totaux'));
    }

    public function create(Commande $commande)
    {
        $commande->load(['client', 'semi', 'paiements']);

        if ($commande->reste_a_payer <= 0) {
            return redirect()->route('commandes.show', $commande)
                ->with('info', 'Cette commande est déjà entièrement payée.');
        }

        $paiement = new Paiement([
            'date_paiement' => now(),
            'montant_paye' => $commande->reste_a_payer,
            'commission_prelevee' => $commande->reste_commission,
        ]);

        return view('paiements.create', compact('commande', 'paiement'));
    }

    public function store(Request $request, Commande $commande)
    {
        $commande->load('paiements');

        $donnees = $this->valider($request, $commande->reste_a_payer, $commande->reste_commission);

        $commande->paiements()->create($donnees);

        return redirect()->route('commandes.show', $commande)
            ->with('success', 'Paiement de '.number_format($donnees['montant_paye'], 0, ',', ' ').' FCFA enregistré.');
    }

    public function edit(Paiement $paiement)
    {
        $paiement->load('commande.client', 'commande.paiements');

        return view('paiements.edit', ['paiement' => $paiement, 'commande' => $paiement->commande]);
    }

    public function update(Request $request, Paiement $paiement)
    {
        $commande = $paiement->commande()->with('paiements')->first();

        // Ce paiement est remplacé : ses montants redeviennent disponibles
        $donnees = $this->valider(
            $request,
            $commande->reste_a_payer + $paiement->montant_paye,
            $commande->reste_commission + $paiement->commission_prelevee,
        );

        $paiement->update($donnees);

        return redirect()->route('commandes.show', $commande)
            ->with('success', 'Paiement modifié.');
    }

    public function destroy(Paiement $paiement)
    {
        $commandeId = $paiement->commande_id;

        $paiement->delete();

        return redirect()->route('commandes.show', $commandeId)
            ->with('success', 'Paiement supprimé.');
    }

    private function valider(Request $request, float $resteMax, float $commissionMax): array
    {
        $donnees = $request->validate([
            'montant_paye' => 'required|numeric|gt:0',
            'commission_prelevee' => 'nullable|numeric|min:0',
            'date_paiement' => 'required|date',
            'observation' => 'nullable|string|max:1000',
        ], [], [
            'montant_paye' => 'montant payé',
            'commission_prelevee' => 'commission prélevée',
            'date_paiement' => 'date du paiement',
        ]);

        $donnees['commission_prelevee'] = (float) ($donnees['commission_prelevee'] ?? 0);

        validator($donnees)->after(function (Validator $validator) use ($donnees, $resteMax, $commissionMax) {
            $format = fn ($m) => number_format($m, 0, ',', ' ').' FCFA';

            if (round($donnees['montant_paye'], 2) > round($resteMax, 2)) {
                $validator->errors()->add('montant_paye', 'Le montant dépasse le reste à payer ('.$format($resteMax).').');
            }

            if (round($donnees['commission_prelevee'], 2) > round($commissionMax, 2)) {
                $validator->errors()->add('commission_prelevee', 'La commission dépasse le reste de commission disponible ('.$format($commissionMax).').');
            }

            if ($donnees['commission_prelevee'] > $donnees['montant_paye']) {
                $validator->errors()->add('commission_prelevee', 'La commission prélevée ne peut pas dépasser le montant payé.');
            }
        })->validate();

        return $donnees;
    }
}
