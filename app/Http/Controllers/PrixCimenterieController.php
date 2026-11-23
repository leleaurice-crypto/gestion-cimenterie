<?php

namespace App\Http\Controllers;

use App\Models\PrixCimenterie;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Prix d'un sac à la cimenterie, par type de ciment et date d'application.
 * Chaque commande retient le prix en vigueur à la date de son bordereau ;
 * commission par sac = prix de vente − prix cimenterie.
 */
class PrixCimenterieController extends Controller
{
    public function index()
    {
        $prix = PrixCimenterie::orderByDesc('date_application')->orderBy('type')->get();

        // Prix en vigueur aujourd'hui, par type.
        $enVigueur = collect(PrixCimenterie::TYPES)->map(fn ($libelle, $type) => $prix
            ->where('type', $type)
            ->first(fn ($p) => $p->date_application->lte(today())));

        return view('prix-cimenterie.index', [
            'prix' => $prix,
            'enVigueur' => $enVigueur,
            'nouveau' => new PrixCimenterie(['date_application' => today()]),
        ]);
    }

    public function store(Request $request)
    {
        PrixCimenterie::create($this->valider($request));

        return redirect()
            ->route('prix-cimenterie.index')
            ->with('success', 'Le prix cimenterie a été enregistré. Il s\'applique aux bordereaux livrés à partir de cette date.');
    }

    public function edit(PrixCimenterie $prixCimenterie)
    {
        return view('prix-cimenterie.edit', ['prix' => $prixCimenterie]);
    }

    public function update(Request $request, PrixCimenterie $prixCimenterie)
    {
        $prixCimenterie->update($this->valider($request, $prixCimenterie));

        return redirect()
            ->route('prix-cimenterie.index')
            ->with('success', 'Le prix cimenterie a été modifié. Les commandes déjà enregistrées gardent leur commission ; '
                .'modifiez une commande pour la recalculer.');
    }

    public function destroy(PrixCimenterie $prixCimenterie)
    {
        $prixCimenterie->delete();

        return redirect()
            ->route('prix-cimenterie.index')
            ->with('success', 'Le prix cimenterie a été supprimé.');
    }

    private function valider(Request $request, ?PrixCimenterie $prix = null): array
    {
        $donnees = $request->validate([
            'type' => ['required', Rule::in(array_keys(PrixCimenterie::TYPES))],
            'prix' => ['required', 'numeric', 'gt:0'],
            'date_application' => ['required', 'date'],
        ], [
            'type.required' => 'Choisissez le type de ciment.',
            'type.in' => 'Choisissez le type de ciment.',
            'prix.required' => 'Saisissez le prix d\'un sac à la cimenterie.',
            'prix.numeric' => 'Le prix doit être un nombre.',
            'prix.gt' => 'Le prix doit être supérieur à 0.',
            'date_application.required' => 'Indiquez à partir de quelle date ce prix s\'applique.',
            'date_application.date' => 'La date d\'application n\'est pas valide.',
        ]);

        // Un seul prix par type et par date (pour le commercial connecté).
        $existe = PrixCimenterie::where('type', $donnees['type'])
            ->whereDate('date_application', $donnees['date_application'])
            ->when($prix, fn ($q) => $q->whereKeyNot($prix->id))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'date_application' => 'Un prix existe déjà pour ce type à cette date : modifiez-le plutôt.',
            ]);
        }

        return $donnees;
    }
}
