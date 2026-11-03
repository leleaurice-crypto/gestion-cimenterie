<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaiementRequest;
use App\Models\Avance;
use App\Models\Commande;
use App\Models\Paiement;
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
            ->with(['commande.client', 'commande.semi'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get();

        $totaux = [
            'nombre' => $paiements->count(),
            'montant' => $paiements->sum('montant_paye'),
            'commission' => $paiements->sum('commission_prelevee'),
        ];
        $totaux['net'] = $totaux['montant'] - $totaux['commission'];

        // Commissions masquées : un prélèvement de commission sans versement n'est pas listé.
        if (! commissions_affichees()) {
            $paiements = $paiements->filter(fn ($p) => (float) $p->montant_paye > 0)->values();
            $totaux['nombre'] = $paiements->count();
        }

        return view('paiements.index', compact('paiements', 'totaux'));
    }

    public function create(Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        $commande->load(['client', 'semi', 'paiements']);

        return view('paiements.create', compact('commande'));
    }

    public function store(PaiementRequest $request, Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        $excedent = DB::transaction(function () use ($request, $commande) {
            // Verrouille la commande pour éviter deux paiements simultanés qui dépasseraient le reste.
            $commande = Commande::lockForUpdate()->findOrFail($commande->id);

            // Le montant n'est pas plafonné : l'excédent devient une avance du client.
            $this->verifierPlafonds($request, null, $commande->reste_commission);

            $verse = round((float) $request->montant_paye, 2);
            $reste = max(0, round((float) $commande->reste_a_payer, 2));
            $pourCommande = min($verse, $reste);
            $excedent = round($verse - $pourCommande, 2);

            if ($pourCommande > 0 || (float) $request->commission_prelevee > 0) {
                $commande->paiements()->create(['montant_paye' => $pourCommande] + $request->validated());
            }

            if ($excedent > 0) {
                $commande->client->avances()->create([
                    'montant' => $excedent,
                    'date_avance' => $request->date_paiement,
                    'observation' => trim('Excédent du paiement sur la commande n° '.$commande->id.'. '.$request->observation),
                ]);
            }

            return $excedent;
        });

        $message = 'Le paiement a été enregistré.';

        if ($excedent > 0) {
            $message = 'La commande est soldée. L\'excédent de '.format_fcfa($excedent)
                .' a été enregistré comme avance du client ; il sera prélevé sur sa prochaine commande.';
        }

        return redirect()
            ->route('commandes.show', $commande)
            ->with('success', $message);
    }

    public function edit(Paiement $paiement)
    {
        $paiement->load('commande.client', 'commande.semi', 'commande.paiements');
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        return view('paiements.edit', compact('paiement'));
    }

    public function update(PaiementRequest $request, Paiement $paiement)
    {
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        DB::transaction(function () use ($request, $paiement) {
            $commande = Commande::lockForUpdate()->findOrFail($paiement->commande_id);

            $this->verifierPlafonds(
                $request,
                $commande->reste_a_payer + $paiement->montant_paye,
                $commande->reste_commission + $paiement->commission_prelevee
            );

            // Un paiement prélevé sur une avance ne peut pas dépasser ce qui reste de l'avance.
            if ($paiement->avance_id) {
                $avance = Avance::lockForUpdate()->with('paiements')->findOrFail($paiement->avance_id);
                $disponible = $avance->solde + $paiement->montant_paye;

                if (round((float) $request->montant_paye, 2) > round((float) $disponible, 2)) {
                    throw ValidationException::withMessages([
                        'montant_paye' => 'Ce paiement vient d\'une avance : il ne peut pas dépasser '.format_fcfa($disponible).'.',
                    ]);
                }
            }

            $paiement->update($request->validated());
        });

        return redirect()
            ->route('commandes.show', $paiement->commande_id)
            ->with('success', 'Le paiement a été modifié.');
    }

    public function destroy(Paiement $paiement)
    {
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        $paiement->delete();

        return redirect()
            ->route('commandes.show', $paiement->commande_id)
            ->with('success', $paiement->avance_id
                ? 'Le paiement a été supprimé ; son montant est de nouveau disponible sur l\'avance du client.'
                : 'Le paiement a été supprimé.');
    }

    /**
     * Même règle qu'avant : un paiement ne peut dépasser ni le reste à payer
     * ni la commission restante.
     */
    private function verifierPlafonds(PaiementRequest $request, $resteDisponible, $commissionDisponible): void
    {
        $erreurs = [];

        if ($resteDisponible !== null && round((float) $request->montant_paye, 2) > round((float) $resteDisponible, 2)) {
            $erreurs['montant_paye'] = 'Le montant payé dépasse le reste à payer ('.format_fcfa($resteDisponible).'). '
                .'Pour un versement supérieur, enregistrez un nouveau paiement : l\'excédent deviendra une avance.';
        }

        if (round((float) $request->commission_prelevee, 2) > round((float) $commissionDisponible, 2)) {
            $erreurs['commission_prelevee'] = 'La commission dépasse la commission restante ('.format_fcfa($commissionDisponible).').';
        }

        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }
    }
}
