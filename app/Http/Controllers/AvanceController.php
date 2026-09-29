<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvanceRequest;
use App\Models\Avance;
use App\Models\Client;
use App\Models\Commande;
use App\Services\AvanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AvanceController extends Controller
{
    /**
     * Liste de toutes les avances (référentiel commun à toutes les périodes).
     */
    public function index(Request $request)
    {
        $filtre = $request->query('filtre', 'disponibles');

        $avances = Avance::with(['client', 'paiements'])
            ->orderByDesc('date_avance')
            ->orderByDesc('id')
            ->get();

        $totaux = [
            'recu' => $avances->sum('montant'),
            'utilise' => $avances->sum(fn ($a) => $a->montant_utilise),
            'disponible' => $avances->sum(fn ($a) => $a->solde),
        ];

        if ($filtre === 'disponibles') {
            $avances = $avances->filter(fn ($a) => $a->solde > 0);
        }

        return view('avances.index', compact('avances', 'totaux', 'filtre'));
    }

    public function create(Client $client)
    {
        return view('avances.create', ['client' => $client, 'avance' => new Avance()]);
    }

    public function store(AvanceRequest $request, Client $client)
    {
        $client->avances()->create($request->validated());

        return redirect()
            ->route('clients.show', $client)
            ->with('success', 'Avance de '.format_fcfa($request->montant).' enregistrée pour '.$client->nom.'. Elle sera prélevée automatiquement sur ses prochaines commandes.');
    }

    public function edit(Avance $avance)
    {
        $avance->load('client', 'paiements');

        return view('avances.edit', ['avance' => $avance, 'client' => $avance->client]);
    }

    public function update(AvanceRequest $request, Avance $avance)
    {
        $avance->load('paiements');
        $utilise = (float) $avance->montant_utilise;

        if (round((float) $request->montant, 2) < round($utilise, 2)) {
            throw ValidationException::withMessages([
                'montant' => 'Le montant ne peut pas être inférieur à la part déjà utilisée ('.format_fcfa($utilise).').',
            ]);
        }

        $avance->update($request->validated());

        return redirect()
            ->route('clients.show', $avance->client_id)
            ->with('success', 'L\'avance a été modifiée.');
    }

    public function destroy(Avance $avance)
    {
        if ($avance->paiements()->exists()) {
            return back()->with(
                'error',
                'Cette avance a déjà été utilisée sur des commandes. Supprimez d\'abord les paiements correspondants.'
            );
        }

        $avance->delete();

        return redirect()
            ->route('clients.show', $avance->client_id)
            ->with('success', 'L\'avance a été supprimée.');
    }

    /**
     * Prélève manuellement les avances du client sur une commande existante.
     */
    public function appliquer(Commande $commande, AvanceService $service)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        $montant = $service->appliquer($commande);

        return redirect()
            ->route('commandes.show', $commande)
            ->with(
                $montant > 0 ? 'success' : 'info',
                $montant > 0
                    ? format_fcfa($montant).' prélevé(s) sur l\'avance du client.'
                    : 'Aucune avance disponible à prélever pour cette commande.'
            );
    }
}
