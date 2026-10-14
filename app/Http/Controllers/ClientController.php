<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $recherche = trim((string) $request->query('q'));

        $clients = Client::query()
            ->withCount('commandes')
            ->with('avances.paiements')
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where(function ($q) use ($recherche) {
                    $q->where('nom', 'like', "%{$recherche}%")
                        ->orWhere('telephone', 'like', "%{$recherche}%")
                        ->orWhere('quartier', 'like', "%{$recherche}%");
                });
            })
            ->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients', 'recherche'));
    }

    public function create()
    {
        return view('clients.create');
    }

    public function store(ClientRequest $request)
    {
        $client = Client::create($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('success', "Le client « {$client->nom} » a été ajouté.");
    }

    public function show(Client $client)
    {
        $commandes = $client->commandes()
            ->with(['semi.periode', 'paiements'])
            ->latest()
            ->get();

        $totaux = [
            'commandes' => $commandes->count(),
            'montant' => $commandes->sum('montant_total'),
            'paye' => $commandes->sum(fn ($c) => $c->total_paye),
            'reste' => $commandes->sum(fn ($c) => $c->reste_a_payer),
        ];

        $avances = $client->avances()
            ->with('paiements.commande.semi.periode')
            ->orderByDesc('date_avance')
            ->orderByDesc('id')
            ->get();

        $totaux['avance_disponible'] = $avances->sum(fn ($a) => $a->solde);

        return view('clients.show', compact('client', 'commandes', 'totaux', 'avances'));
    }

    public function edit(Client $client)
    {
        return view('clients.edit', compact('client'));
    }

    public function update(ClientRequest $request, Client $client)
    {
        $client->update($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('success', "Le client « {$client->nom} » a été modifié.");
    }

    public function destroy(Client $client)
    {
        $nombre = $client->commandes()->count();

        if ($nombre > 0) {
            return back()->with(
                'error',
                "Impossible de supprimer « {$client->nom} » : ce client a {$nombre} commande(s). Supprimez d'abord ses commandes."
            );
        }

        if ($client->semis()->exists()) {
            return back()->with(
                'error',
                "Impossible de supprimer « {$client->nom} » : des bordereaux (semis) sont à son nom."
            );
        }

        if ($client->avances()->exists()) {
            return back()->with(
                'error',
                "Impossible de supprimer « {$client->nom} » : ce client a des avances enregistrées. Supprimez d'abord ses avances."
            );
        }

        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('success', "Le client « {$client->nom} » a été supprimé.");
    }
}
