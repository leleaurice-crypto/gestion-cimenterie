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

        // Dette du client sur ses autres commandes : le surplus d'un versement les paiera.
        $autresDettes = (float) Commande::where('client_id', $commande->client_id)
            ->whereKeyNot($commande->id)
            ->with('paiements')
            ->get()
            ->sum(fn (Commande $c) => max(0, (float) $c->reste_a_payer));

        return view('paiements.create', compact('commande', 'autresDettes'));
    }

    public function store(PaiementRequest $request, Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        [$repartition, $avance] = DB::transaction(function () use ($request, $commande) {
            // Verrouille la commande pour éviter deux paiements simultanés qui dépasseraient le reste.
            $commande = Commande::lockForUpdate()->findOrFail($commande->id);

            // Le montant n'est pas plafonné : le surplus paie les autres commandes du client, puis devient une avance.
            $this->verifierPlafonds($request, null, $commande->reste_commission);

            $verse = round((float) $request->montant_paye, 2);
            $reste = max(0, round((float) $commande->reste_a_payer, 2));
            $pourCommande = min($verse, $reste);
            $surplus = round($verse - $pourCommande, 2);

            if ($pourCommande > 0 || (float) $request->commission_prelevee > 0) {
                $commande->paiements()->create(['montant_paye' => $pourCommande] + $request->validated());
            }

            // Surplus : commandes impayées suivantes du même client, de la plus ancienne à la plus récente
            // (date du bordereau). Même date et même n° de BV ; commission prélevée à 0.
            $repartition = [];

            if ($surplus > 0) {
                foreach ($this->commandesImpayeesDuClient($commande) as $suivante) {
                    $montant = min($surplus, round((float) $suivante->reste_a_payer, 2));

                    $suivante->paiements()->create([
                        'montant_paye' => $montant,
                        'commission_prelevee' => 0,
                        'numero_bv' => $request->numero_bv,
                        'date_paiement' => $request->date_paiement,
                        'observation' => 'Surplus du versement du '.\Illuminate\Support\Carbon::parse($request->date_paiement)->format('d/m/Y')
                            .' sur la commande n° '.$commande->id.($request->numero_bv ? ' (BV '.$request->numero_bv.')' : ''),
                    ]);

                    $repartition[$suivante->id] = $montant;
                    $surplus = round($surplus - $montant, 2);

                    if ($surplus <= 0) {
                        break;
                    }
                }
            }

            // Plus aucune commande impayée : le reste devient une avance du client.
            if ($surplus > 0) {
                $commande->client->avances()->create([
                    'montant' => $surplus,
                    'date_avance' => $request->date_paiement,
                    'observation' => trim('Excédent du paiement sur la commande n° '.$commande->id.'. '.$request->observation),
                ]);
            }

            return [$repartition, $surplus];
        });

        $message = 'Le paiement a été enregistré.';

        if ($repartition || $avance > 0) {
            $parties = collect($repartition)->map(fn ($montant, $id) => format_fcfa($montant).' sur la commande n° '.$id)->values();

            if ($avance > 0) {
                $parties->push(format_fcfa($avance).' enregistrés comme avance du client (prélevés sur sa prochaine commande)');
            }

            $message = 'La commande est soldée. Surplus : '.$parties->implode(' ; ').'.';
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
     * Autres commandes impayées du client (tous mois confondus), de la plus ancienne à la plus récente.
     *
     * @return \Illuminate\Support\Collection<int, Commande>
     */
    private function commandesImpayeesDuClient(Commande $commande)
    {
        return Commande::where('client_id', $commande->client_id)
            ->whereKeyNot($commande->id)
            ->with(['semi', 'paiements'])
            ->lockForUpdate()
            ->get()
            ->filter(fn (Commande $c) => round((float) $c->reste_a_payer, 2) > 0)
            ->sortBy(fn (Commande $c) => [($c->semi->date_livraison ?? $c->created_at)->format('Y-m-d'), $c->id])
            ->values();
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
