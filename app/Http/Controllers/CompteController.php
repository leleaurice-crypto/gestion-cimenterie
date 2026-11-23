<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Comptes des commerciaux, gérés par l'administrateur.
 * L'administrateur ne voit pas les ventes des autres : seulement leurs comptes.
 */
class CompteController extends Controller
{
    public function index()
    {
        $comptes = User::orderByDesc('is_admin')->orderBy('name')->get();

        return view('comptes.index', compact('comptes'));
    }

    public function create()
    {
        return view('comptes.create', ['compte' => new User(['actif' => true])]);
    }

    public function store(Request $request)
    {
        $donnees = $this->valider($request, null);

        $compte = User::create($donnees);

        return redirect()
            ->route('comptes.index')
            ->with('success', "Le compte de {$compte->name} a été créé. Communiquez-lui son adresse e-mail et son mot de passe.");
    }

    public function edit(User $compte)
    {
        return view('comptes.edit', compact('compte'));
    }

    public function update(Request $request, User $compte)
    {
        $donnees = $this->valider($request, $compte);

        // L'administrateur ne peut ni se désactiver ni se retirer ses propres droits.
        if ($compte->is($request->user())) {
            $donnees['actif'] = true;
            $donnees['is_admin'] = true;
        }

        if (blank($donnees['password'] ?? null)) {
            unset($donnees['password']);
        }

        $compte->update($donnees);

        return redirect()
            ->route('comptes.index')
            ->with('success', "Le compte de {$compte->name} a été modifié.");
    }

    private function valider(Request $request, ?User $compte): array
    {
        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($compte?->id)],
            'password' => [$compte ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'Adresse e-mail invalide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            'password.required' => 'Choisissez un mot de passe.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ]);

        return $donnees + [
            'actif' => $request->boolean('actif'),
            'is_admin' => $request->boolean('is_admin'),
            'voit_commissions' => $request->boolean('voit_commissions'),
        ];
    }
}
