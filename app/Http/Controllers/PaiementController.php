<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaiementRequest;
use App\Models\Avance;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Versement;
use App\Services\EncaissementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaiementController extends Controller
{
    public function index()
    {
        $paiements = Paiement::whereHas(
            'commande.semi',
            fn ($q) => $q->where('periode_id', $this->periodeCourante()->id)
        )
            ->with(['commande.client', 'commande.semi', 'versement'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get();

        $totaux = [
            'nombre' => $paiements->count(),
            'montant' => $paiements->sum('montant_paye'),
            'depose' => $paiements->sum(fn ($p) => $p->versement?->montant ?? 0),
        ];

        return view('paiements.index', compact('paiements', 'totaux'));
    }

    public function create(Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        $commande->load(['client', 'semi', 'paiements']);

        return view('paiements.create', compact('commande'));
    }

    public function store(PaiementRequest $request, Commande $commande, EncaissementService $encaissement)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        $resultat = $encaissement->encaisser($commande, $request->safe()->only(['montant_paye', 'date_paiement', 'observation']), $request->depot());

        $message = 'Le paiement a été enregistré.';

        if ($resultat['excedent'] > 0) {
            $message = 'La commande est soldée. L\'excédent de '.format_fcfa($resultat['excedent'])
                .' a été enregistré comme avance du client ; il sera prélevé sur sa prochaine commande.';
        }

        if ($resultat['versement']) {
            $message .= ' BV n° '.$resultat['versement']->numero_bv.' ('.format_fcfa($resultat['versement']->montant)
                .') enregistré sur le bordereau '.$commande->semi->numero.'.';
        }

        return redirect()
            ->route('commandes.show', $commande)
            ->with('success', $message);
    }

    public function edit(Paiement $paiement)
    {
        $paiement->load('commande.client', 'commande.semi', 'commande.paiements', 'versement');
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        return view('paiements.edit', compact('paiement'));
    }

    public function update(PaiementRequest $request, Paiement $paiement)
    {
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        DB::transaction(function () use ($request, $paiement) {
            $commande = Commande::lockForUpdate()->with('paiements')->findOrFail($paiement->commande_id);
            $montant = round((float) $request->montant_paye, 2);
            $disponible = round((float) $commande->reste_a_payer + (float) $paiement->montant_paye, 2);

            // Un paiement ne peut pas dépasser le reste à payer de la commande.
            if ($montant > $disponible) {
                throw ValidationException::withMessages([
                    'montant_paye' => 'Le montant payé dépasse le reste à payer ('.format_fcfa($disponible).'). '
                        .'Pour un versement supérieur, enregistrez un nouveau paiement : l\'excédent deviendra une avance.',
                ]);
            }

            // Un paiement prélevé sur une avance ne peut pas dépasser ce qui reste de l'avance.
            if ($paiement->avance_id) {
                $avance = Avance::lockForUpdate()->with('paiements')->findOrFail($paiement->avance_id);
                $disponible = $avance->solde + $paiement->montant_paye;

                if ($montant > round((float) $disponible, 2)) {
                    throw ValidationException::withMessages([
                        'montant_paye' => 'Ce paiement vient d\'une avance : il ne peut pas dépasser '.format_fcfa($disponible).'.',
                    ]);
                }
            }

            $paiement->update($request->safe()->only(['montant_paye', 'date_paiement', 'observation']));
            $this->synchroniserDepot($paiement, $request->depot());
        });

        return redirect()
            ->route('commandes.show', $paiement->commande_id)
            ->with('success', 'Le paiement a été modifié.');
    }

    public function destroy(Paiement $paiement)
    {
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        $versement = $paiement->versement;
        $paiement->delete();

        $message = $paiement->avance_id
            ? 'Le paiement a été supprimé ; son montant est de nouveau disponible sur l\'avance du client.'
            : 'Le paiement a été supprimé.';

        // Le dépôt à la banque a bien eu lieu : il reste enregistré sur le bordereau.
        if ($versement) {
            $message .= ' Le BV n° '.$versement->numero_bv.' reste enregistré sur le bordereau '.$paiement->commande->semi->numero.'.';
        }

        return redirect()
            ->route('commandes.show', $paiement->commande_id)
            ->with('success', $message);
    }

    /**
     * BV saisi avec le paiement : créé, modifié ou retiré selon le formulaire.
     */
    private function synchroniserDepot(Paiement $paiement, array $depot): void
    {
        $versement = $paiement->versement;

        if (empty($depot['numero_bv'])) {
            $versement?->delete();

            return;
        }

        $donnees = [
            'numero_bv' => $depot['numero_bv'],
            'montant' => $depot['montant_depose'],
            'date_versement' => $paiement->date_paiement,
        ];

        $versement
            ? $versement->update($donnees)
            : Versement::create($donnees + [
                'semi_id' => $paiement->commande->semi_id,
                'paiement_id' => $paiement->id,
                'observation' => 'Versement de '.$paiement->commande->client->nom.' (commande n° '.$paiement->commande_id.')',
            ]);
    }
}
