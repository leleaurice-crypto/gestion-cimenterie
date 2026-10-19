<?php

namespace App\Http\Controllers;

use App\Http\Requests\SemiRequest;
use App\Models\Client;
use App\Models\Semi;

class SemiController extends Controller
{
    public function index()
    {
        $semis = Semi::where('periode_id', $this->periodeCourante()->id)
            ->with(['client', 'commandes.paiements'])
            ->orderByRaw('date_livraison is null')
            ->orderBy('date_livraison')
            ->orderBy('numero')
            ->get();

        return view('semis.index', compact('semis'));
    }

    public function create()
    {
        return view('semis.create', [
            'semi' => new Semi(['client_id' => request()->integer('client') ?: null]),
            'clients' => $this->clients(),
        ]);
    }

    public function store(SemiRequest $request)
    {
        $semi = Semi::create($request->donneesSemi() + [
            'periode_id' => $this->periodeCourante()->id,
        ]);

        return redirect()
            ->route('semis.index')
            ->with('success', "Le semi « {$semi->numero} » a été ajouté.");
    }

    public function show(Semi $semi)
    {
        $this->verifierPeriode($semi->periode_id);

        $semi->load(['periode', 'client', 'commandes.client', 'commandes.paiements']);

        return view('semis.show', compact('semi'));
    }

    public function edit(Semi $semi)
    {
        $this->verifierPeriode($semi->periode_id);

        $semi->load('commandes', 'periode');

        return view('semis.edit', ['semi' => $semi, 'clients' => $this->clients()]);
    }

    public function update(SemiRequest $request, Semi $semi)
    {
        $this->verifierPeriode($semi->periode_id);

        $semi->update($request->donneesSemi());

        return redirect()
            ->route('semis.index')
            ->with('success', "Le semi « {$semi->numero} » a été modifié.");
    }

    public function destroy(Semi $semi)
    {
        $this->verifierPeriode($semi->periode_id);

        $nombre = $semi->commandes()->count();

        if ($nombre > 0) {
            return back()->with(
                'error',
                "Impossible de supprimer le semi « {$semi->numero} » : il contient {$nombre} commande(s). Supprimez d'abord ses commandes."
            );
        }

        $semi->delete();

        return redirect()
            ->route('semis.index')
            ->with('success', "Le semi « {$semi->numero} » a été supprimé.");
    }

    private function clients()
    {
        return Client::orderBy('nom')->get(['id', 'nom', 'telephone']);
    }
}
