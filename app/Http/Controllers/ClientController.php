<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $recherche = trim((string) $request->query('q'));

        $clients = Client::query()
            ->when($recherche, fn ($q) => $q->where(fn ($q) => $q
                ->where('nom', 'like', "%$recherche%")
                ->orWhere('telephone', 'like', "%$recherche%")
                ->orWhere('quartier', 'like', "%$recherche%")))
            ->with('commandes.paiements')
            ->orderBy('nom')
            ->get();

        return view('clients.index', compact('clients', 'recherche'));
    }

    public function create(Request $request)
    {
        return view('clients.create', ['retour' => $this->retourAutorise($request->query('retour'))]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->valider($request));

        // Création depuis le formulaire de commande : on y retourne avec le client choisi
        if ($retour = $this->retourAutorise($request->input('retour'))) {
            $separateur = str_contains($retour, '?') ? '&' : '?';

            return redirect($retour.$separateur.'client_id='.$client->id)
                ->with('success', "Client « {$client->nom} » ajouté.");
        }

        return redirect()->route('clients.index')
            ->with('success', "Client « {$client->nom} » ajouté.");
    }

    public function show(Client $client)
    {
        $client->load(['commandes.semi.periode', 'commandes.paiements']);

        $commandes = $client->commandes->sortByDesc(fn ($c) => $c->semi->date_livraison ?? $c->created_at);

        return view('clients.show', compact('client', 'commandes'));
    }

    public function edit(Client $client)
    {
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->valider($request));

        return redirect()->route('clients.index')
            ->with('success', "Client « {$client->nom} » modifié.");
    }

    public function destroy(Client $client)
    {
        if ($client->commandes()->exists()) {
            return back()->with('error', "Impossible de supprimer « {$client->nom} » : ce client a des commandes enregistrées.");
        }

        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', 'Client supprimé.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => 'required|string|max:255',
            'telephone' => 'required|string|max:50',
            'quartier' => 'required|string|max:255',
        ]);
    }

    /**
     * N'accepte qu'un chemin interne à l'application (pas d'URL externe).
     */
    private function retourAutorise(?string $retour): ?string
    {
        return $retour && str_starts_with($retour, '/') && ! str_starts_with($retour, '//')
            ? $retour
            : null;
    }
}
