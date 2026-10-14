<?php

namespace App\Http\Controllers;

use App\Http\Requests\SemiRequest;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Semi;
use App\Services\CompteCimenterie;
use Illuminate\Support\Facades\DB;

class SemiController extends Controller
{
    public function index(CompteCimenterie $compte)
    {
        $semis = Semi::where('periode_id', $this->periodeCourante()->id)
            ->with(['client', 'commandes.paiements'])
            ->orderByRaw('date_livraison is null')
            ->orderBy('date_livraison')
            ->orderBy('numero')
            ->get();

        return view('semis.index', ['semis' => $semis, 'compte' => $compte->bordereaux()]);
    }

    public function create()
    {
        // Prix cimenterie et destination repris du dernier bordereau saisi.
        $dernier = Semi::latest('id')->first();

        $semi = new Semi([
            'client_id' => request()->integer('client') ?: null,
            'destination' => $dernier?->destination ?? config('cimenterie.destination'),
            'prix32' => $dernier?->prix32 ?? config('cimenterie.prix.32'),
            'prix42' => $dernier?->prix42 ?? config('cimenterie.prix.42'),
        ]);

        return view('semis.create', ['semi' => $semi, 'clients' => $this->clients()]);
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

    public function show(Semi $semi, CompteCimenterie $compte)
    {
        $this->verifierPeriode($semi->periode_id);

        $semi->load(['periode', 'client', 'commandes.client', 'commandes.paiements']);

        return view('semis.show', ['semi' => $semi, 'compte' => $compte->pour($semi)]);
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

        DB::transaction(function () use ($request, $semi) {
            $semi->update($request->donneesSemi());

            // Prix cimenterie corrigé : le prix de vente des commandes suit (prix cimenterie + commission).
            if ($semi->wasChanged(['prix32', 'prix42'])) {
                $semi->commandes->each(function (Commande $commande) use ($semi) {
                    $donnees = $commande->only(['ciment32', 'quantite32', 'ciment42', 'quantite42', 'prix_commission']);
                    $donnees += Commande::prixDeVente($semi, $donnees);

                    $commande->update($donnees + Commande::calculerMontants($donnees));
                });
            }
        });

        return redirect()
            ->route('semis.index')
            ->with('success', "Le semi « {$semi->numero} » a été modifié.");
    }

    public function destroy(Semi $semi)
    {
        $this->verifierPeriode($semi->periode_id);

        if ($semi->versements()->exists()) {
            return back()->with('error', "Impossible de supprimer le semi « {$semi->numero} » : des versements (BV) y sont enregistrés.");
        }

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
