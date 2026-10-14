<?php

namespace App\Http\Requests;

use App\Models\Commande;
use App\Models\Semi;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CommandeRequest extends FormulaireRequest
{
    use ValideDepotBancaire;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ciment32' => $this->boolean('ciment32'),
            'ciment42' => $this->boolean('ciment42'),
        ]);

        // Commissions masquées : le champ n'est pas dans le formulaire, la commission
        // enregistrée est conservée (0 pour une nouvelle commande).
        if (! $this->exists('prix_commission')) {
            $commande = $this->route('commande');

            $this->merge(['prix_commission' => $commande instanceof Commande ? $commande->prix_commission : 0]);
        }
    }

    public function rules(): array
    {
        $periode = $this->attributes->get('periodeCourante');

        // Paiement facultatif saisi avec une nouvelle commande (et son éventuel dépôt à la banque).
        $paiement = $this->route('commande') instanceof Commande ? [] : [
            'paiement_montant' => ['nullable', 'numeric', 'gt:0'],
            'paiement_date' => ['nullable', 'required_with:paiement_montant,numero_bv', 'date'],
        ] + $this->reglesDepot();

        return $paiement + [
            // Seuls les clients et semis du commercial connecté sont acceptés.
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $this->user()->id)],
            'semi_id' => [
                'required', 'integer',
                Rule::exists('semis', 'id')->where('periode_id', $periode?->id)->where('user_id', $this->user()->id),
            ],
            'ciment32' => ['boolean'],
            'quantite32' => ['nullable', 'required_if:ciment32,true', 'integer', 'min:1'],
            'ciment42' => ['boolean'],
            'quantite42' => ['nullable', 'required_if:ciment42,true', 'integer', 'min:1'],
            'prix_commission' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->boolean('ciment32') && ! $this->boolean('ciment42')) {
                    $validator->errors()->add('ciment32', 'Sélectionnez au moins un type de ciment (CPJ 32.5 ou CPJ 42.5).');
                }

                $this->verifierChargementDuSemi($validator);
            },
        ];
    }

    /**
     * Le bordereau doit avoir un prix cimenterie pour chaque type commandé, et la quantité
     * commandée par type ne doit pas dépasser ce qui reste sur le semi.
     */
    private function verifierChargementDuSemi(Validator $validator): void
    {
        if ($validator->errors()->has('semi_id')) {
            return;
        }

        $semi = Semi::with('commandes')->find($this->input('semi_id'));

        if (! $semi) {
            return;
        }

        $commande = $this->route('commande');
        $saufId = $commande instanceof Commande ? $commande->id : null;

        foreach (['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle) {
            if (! $this->boolean('ciment'.$type) || $validator->errors()->has('quantite'.$type)) {
                continue;
            }

            // Le prix de vente se calcule à partir du prix cimenterie du bordereau.
            if ($semi->{'prix'.$type} === null) {
                $validator->errors()->add(
                    'quantite'.$type,
                    "Le prix cimenterie du {$libelle} n'est pas renseigné sur le bordereau {$semi->numero} : complétez le bordereau."
                );

                continue;
            }

            if (! $semi->chargementRenseigne()) {
                continue;
            }

            if (! $semi->{'ciment'.$type}) {
                $validator->errors()->add('quantite'.$type, "Le semi {$semi->numero} ne transporte pas de {$libelle}.");

                continue;
            }

            $restant = $semi->quantiteRestante($type, $saufId);

            if ((int) $this->input('quantite'.$type) > $restant) {
                $validator->errors()->add(
                    'quantite'.$type,
                    "Quantité trop élevée : il ne reste que {$restant} sac(s) de {$libelle} sur le semi {$semi->numero}."
                );
            }
        }
    }

    public function messages(): array
    {
        return parent::messages() + $this->messagesDepot() + [
            'paiement_date.required_with' => 'Indiquez la date du paiement.',
            'semi_id.exists' => 'Le semi choisi n\'appartient pas à la période active.',
            'quantite32.min' => 'La quantité doit être d\'au moins 1 sac.',
            'quantite42.min' => 'La quantité doit être d\'au moins 1 sac.',
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'client',
            'semi_id' => 'semi',
            'quantite32' => 'quantité CPJ 32.5',
            'quantite42' => 'quantité CPJ 42.5',
            'prix_commission' => 'commission par sac',
            'paiement_montant' => 'montant reçu',
            'paiement_date' => 'date du paiement',
        ] + $this->attributsDepot();
    }

    /**
     * Données prêtes à enregistrer : prix de vente calculés (prix cimenterie + commission),
     * champs d'un type non coché vidés.
     */
    public function donneesCommande(): array
    {
        $donnees = $this->safe()->only([
            'client_id', 'semi_id',
            'ciment32', 'quantite32',
            'ciment42', 'quantite42',
            'prix_commission',
        ]);

        foreach (['32', '42'] as $type) {
            if (! $donnees['ciment'.$type]) {
                $donnees['quantite'.$type] = null;
            }
        }

        return $donnees + Commande::prixDeVente(Semi::findOrFail($donnees['semi_id']), $donnees);
    }

    /**
     * Paiement saisi avec la commande, s'il y en a un.
     */
    public function paiementInitial(): array
    {
        return [
            'montant_paye' => $this->validated('paiement_montant'),
            'date_paiement' => $this->validated('paiement_date'),
        ];
    }
}
