<?php

namespace App\Http\Controllers;

use App\Models\Semi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SemiController extends Controller
{
    public function index()
    {
        $semis = $this->periode()->semis()
            ->with('commandes.paiements')
            ->orderByDesc('date_livraison')
            ->orderByDesc('id')
            ->get();

        return view('semis.index', compact('semis'));
    }

    public function create()
    {
        return view('semis.create');
    }

    public function store(Request $request)
    {
        $semi = Semi::create($this->valider($request) + [
            'periode_id' => $this->periode()->id,
        ]);

        return redirect()->route('semis.show', $semi)
            ->with('success', "Semi {$semi->numero} enregistré. Ajoutez maintenant les commandes des clients servis.");
    }

    public function show(Semi $semi)
    {
        $semi->load(['periode', 'commandes.client', 'commandes.paiements']);

        return view('semis.show', compact('semi'));
    }

    public function edit(Semi $semi)
    {
        return view('semis.edit', compact('semi'));
    }

    public function update(Request $request, Semi $semi)
    {
        $semi->update($this->valider($request, $semi));

        return redirect()->route('semis.show', $semi)
            ->with('success', "Semi {$semi->numero} modifié.");
    }

    public function destroy(Semi $semi)
    {
        if ($semi->commandes()->exists()) {
            return back()->with('error', "Impossible de supprimer le semi {$semi->numero} : il contient des commandes. Supprimez-les d'abord.");
        }

        $semi->delete();

        return redirect()->route('semis.index')
            ->with('success', 'Semi supprimé.');
    }

    private function valider(Request $request, ?Semi $semi = null): array
    {
        return $request->validate([
            'numero' => ['required', 'string', 'max:255', Rule::unique('semis', 'numero')->ignore($semi)],
            'nom' => 'required|string|max:255',
            'date_livraison' => 'nullable|date',
        ], [
            'numero.unique' => 'Ce numéro de semi existe déjà.',
        ]);
    }
}
