<?php

namespace App\Http\Requests;

use App\Models\Commande;
use App\Models\Semi;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CommandeRequest extends FormulaireRequest
{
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

        return [
            // Seuls les clients et semis du commercial connecté sont acceptés.
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $this->user()->id)],
            'semi_id' => [
                'required', 'integer',
                Rule::exists('semis', 'id')->where('periode_id', $periode?->id)->where('user_id', $this->user()->id),
            ],
            'ciment32' => ['boolean'],
            'quantite32' => ['nullable', 'required_if:ciment32,true', 'integer', 'min:1'],
            'prix32' => ['nullable', 'required_if:ciment32,true', 'numeric', 'min:0'],
            'ciment42' => ['boolean'],
            'quantite42' => ['nullable', 'required_if:ciment42,true', 'integer', 'min:1'],
            'prix42' => ['nullable', 'required_if:ciment42,true', 'numeric', 'min:0'],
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
                $this->verifierMontantDejaPaye($validator);
            },
        ];
    }

    /**
     * En modification : le nouveau montant ne peut pas être inférieur à ce que le client a déjà payé.
     */
    private function verifierMontantDejaPaye(Validator $validator): void
    {
        $commande = $this->route('commande');

        if (! $commande instanceof Commande || $validator->errors()->isNotEmpty()) {
            return;
        }

        $dejaPaye = round((float) $commande->paiements()->sum('montant_paye'), 2);
        $nouveauMontant = round(Commande::calculerMontants($this->all())['montant_total'], 2);

        if ($nouveauMontant < $dejaPaye) {
            $validator->errors()->add(
                'montant_total',
                'Le nouveau montant ('.format_fcfa($nouveauMontant).') est inférieur à ce que le client a déjà payé ('
                .format_fcfa($dejaPaye).'). Modifiez ou supprimez d\'abord ses paiements.'
            );
        }
    }

    /**
     * La quantité commandée par type ne doit pas dépasser ce qui reste sur le semi.
     */
    private function verifierChargementDuSemi(Validator $validator): void
    {
        if ($validator->errors()->has('semi_id')) {
            return;
        }

        $semi = Semi::with('commandes')->find($this->input('semi_id'));

        if (! $semi || ! $semi->chargementRenseigne()) {
            return;
        }

        $commande = $this->route('commande');
        $saufId = $commande instanceof Commande ? $commande->id : null;

        foreach (['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle) {
            if (! $this->boolean('ciment'.$type) || $validator->errors()->has('quantite'.$type)) {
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
        return parent::messages() + [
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
            'prix32' => 'prix CPJ 32.5',
            'quantite42' => 'quantité CPJ 42.5',
            'prix42' => 'prix CPJ 42.5',
            'prix_commission' => 'commission par sac',
        ];
    }

    /**
     * Données prêtes à enregistrer : les champs d'un type non coché sont vidés.
     */
    public function donneesCommande(): array
    {
        $donnees = $this->safe()->only([
            'client_id', 'semi_id',
            'ciment32', 'quantite32', 'prix32',
            'ciment42', 'quantite42', 'prix42',
            'prix_commission',
        ]);

        foreach (['32', '42'] as $type) {
            if (! $donnees['ciment'.$type]) {
                $donnees['quantite'.$type] = null;
                $donnees['prix'.$type] = null;
            }
        }

        return $donnees;
    }
}
