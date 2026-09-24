<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Commande;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CommandeController extends Controller
{
    public function index(Request $request)
    {
        $statut = $request->query('statut');

        $commandes = Commande::pourPeriode($this->periode()->id)
            ->with(['client', 'semi', 'paiements'])
            ->latest('id')
            ->get();

        // Les totaux portent sur toute la période, le filtre ne change que la liste
        $totaux = [
            'commandes' => $commandes->count(),
            'chiffre_affaires' => $commandes->sum('montant_total'),
            'paye' => $commandes->sum('total_paye'),
            'reste' => $commandes->sum('reste_a_payer'),
            'commission' => $commandes->sum('commission_totale'),
            'commission_prelevee' => $commandes->sum('commission_prelevee'),
            'reste_commission' => $commandes->sum('reste_commission'),
            'banque' => $commandes->sum('montant_banque'),
        ];

        if (in_array($statut, [Commande::STATUT_PAYEE, Commande::STATUT_PARTIELLE, Commande::STATUT_IMPAYEE], true)) {
            $commandes = $commandes->where('statut', $statut);
        }

        return view('commandes.index', compact('commandes', 'totaux', 'statut'));
    }

    public function create(Request $request)
    {
        // Pré-remplit les prix avec ceux de la dernière commande saisie
        $derniere = Commande::latest('id')->first();

        $commande = new Commande([
            'semi_id' => $request->query('semi_id'),
            'client_id' => $request->query('client_id'),
            'ciment32' => true,
            'prix32' => $derniere?->prix32,
            'prix42' => $derniere?->prix42,
            'prix_commission' => $derniere?->prix_commission,
        ]);

        return view('commandes.create', $this->donneesFormulaire($commande));
    }

    public function store(Request $request)
    {
        $commande = Commande::create($this->valider($request));

        return redirect()->route('commandes.show', $commande)
            ->with('success', 'Commande enregistrée : '.number_format($commande->montant_total, 0, ',', ' ').' FCFA.');
    }

    public function show(Commande $commande)
    {
        $commande->load(['client', 'semi.periode', 'paiements']);

        return view('commandes.show', compact('commande'));
    }

    public function edit(Commande $commande)
    {
        return view('commandes.edit', $this->donneesFormulaire($commande));
    }

    public function update(Request $request, Commande $commande)
    {
        $commande->update($this->valider($request, $commande));

        return redirect()->route('commandes.show', $commande)
            ->with('success', 'Commande modifiée.');
    }

    public function destroy(Commande $commande)
    {
        $semiId = $commande->semi_id;

        $commande->paiements()->delete();
        $commande->delete();

        return redirect()->route('semis.show', $semiId)
            ->with('success', 'Commande et paiements associés supprimés.');
    }

    private function donneesFormulaire(Commande $commande): array
    {
        $semis = $this->periode()->semis()
            ->orderByDesc('date_livraison')
            ->orderByDesc('id')
            ->get();

        // En modification, le semi d'origine reste proposé même s'il est d'une autre période
        if ($commande->semi && ! $semis->contains($commande->semi)) {
            $semis->prepend($commande->semi);
        }

        return [
            'commande' => $commande,
            'clients' => Client::orderBy('nom')->get(),
            'semis' => $semis,
        ];
    }

    private function valider(Request $request, ?Commande $commande = null): array
    {
        $semisAutorises = $this->periode()->semis()->pluck('id');

        if ($commande) {
            $semisAutorises->push($commande->semi_id);
        }

        $donnees = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'semi_id' => ['required', Rule::in($semisAutorises->all())],

            'ciment32' => 'boolean',
            'quantite32' => 'exclude_unless:ciment32,1|required|integer|min:1',
            'prix32' => 'exclude_unless:ciment32,1|required|numeric|min:0',

            'ciment42' => 'boolean',
            'quantite42' => 'exclude_unless:ciment42,1|required|integer|min:1',
            'prix42' => 'exclude_unless:ciment42,1|required|numeric|min:0',

            'prix_commission' => 'required|numeric|min:0',
        ], [
            'semi_id.in' => 'Choisissez un semi de la période en cours.',
        ], [
            'client_id' => 'client',
            'semi_id' => 'semi',
            'quantite32' => 'quantité 32.5',
            'prix32' => 'prix 32.5',
            'quantite42' => 'quantité 42.5',
            'prix42' => 'prix 42.5',
            'prix_commission' => 'commission par sac',
        ]);

        $donnees['ciment32'] = $request->boolean('ciment32');
        $donnees['ciment42'] = $request->boolean('ciment42');

        validator($donnees)->after(function (Validator $validator) use ($donnees, $commande) {
            if (! $donnees['ciment32'] && ! $donnees['ciment42']) {
                $validator->errors()->add('ciment32', 'Cochez au moins un type de ciment.');

                return;
            }

            // Une commande ne peut pas valoir moins que ce que le client a déjà payé
            if ($commande) {
                $simulation = (new Commande)->forceFill($donnees);
                $montant = $simulation->montant32 + $simulation->montant42;
                $commission = $simulation->quantite_totale * (float) $donnees['prix_commission'];

                if ($montant < $commande->total_paye) {
                    $validator->errors()->add('quantite32', 'Le nouveau montant ('.number_format($montant, 0, ',', ' ').' FCFA) est inférieur à ce que le client a déjà payé ('.number_format($commande->total_paye, 0, ',', ' ').' FCFA).');
                }

                if ($commission < $commande->commission_prelevee) {
                    $validator->errors()->add('prix_commission', 'La nouvelle commission est inférieure à la commission déjà prélevée ('.number_format($commande->commission_prelevee, 0, ',', ' ').' FCFA).');
                }
            }
        })->validate();

        return $donnees;
    }
}
