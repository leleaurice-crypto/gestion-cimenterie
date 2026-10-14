<?php

namespace App\Http\Controllers;

use App\Http\Requests\VersementRequest;
use App\Models\Semi;
use App\Models\Versement;

/**
 * Bordereaux de versement (BV) déposés à la cimenterie, saisis directement sur un bordereau de livraison.
 */
class VersementController extends Controller
{
    public function store(VersementRequest $request, Semi $semi)
    {
        $this->verifierPeriode($semi->periode_id);

        $versement = $semi->versements()->create($request->validated());

        return redirect()
            ->route('semis.show', $semi)
            ->with('success', 'BV n° '.$versement->numero_bv.' ('.format_fcfa($versement->montant).') enregistré.');
    }

    public function edit(Versement $versement)
    {
        $versement->load('semi.periode', 'paiement.commande.client');
        $this->verifierPeriode($versement->semi->periode_id);

        return view('versements.edit', compact('versement'));
    }

    public function update(VersementRequest $request, Versement $versement)
    {
        $this->verifierPeriode($versement->semi->periode_id);

        $versement->update($request->validated());

        return redirect()
            ->route('semis.show', $versement->semi_id)
            ->with('success', 'Le BV n° '.$versement->numero_bv.' a été modifié.');
    }

    public function destroy(Versement $versement)
    {
        $this->verifierPeriode($versement->semi->periode_id);

        $versement->delete();

        return redirect()
            ->route('semis.show', $versement->semi_id)
            ->with('success', 'Le BV n° '.$versement->numero_bv.' a été supprimé.');
    }
}
