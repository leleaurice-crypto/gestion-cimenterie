<?php

namespace App\Http\Requests;

use App\Models\Semi;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SemiRequest extends FormulaireRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ciment32' => $this->boolean('ciment32'),
            'ciment42' => $this->boolean('ciment42'),
        ]);
    }

    public function rules(): array
    {
        return [
            'numero' => [
                'required', 'string', 'max:255',
                // Numéro unique pour un même commercial.
                Rule::unique('semis', 'numero')->where('user_id', $this->user()->id)->ignore($this->route('semi')),
            ],
            // Client titulaire du bordereau, parmi les clients du commercial connecté.
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $this->user()->id)],
            'date_livraison' => ['nullable', 'date'],
            'destination' => ['nullable', 'string', 'max:255'],
            'ciment32' => ['boolean'],
            'quantite32' => ['nullable', 'required_if:ciment32,true', 'integer', 'min:1'],
            'prix32' => ['nullable', 'required_if:ciment32,true', 'numeric', 'min:0'],
            'ciment42' => ['boolean'],
            'quantite42' => ['nullable', 'required_if:ciment42,true', 'integer', 'min:1'],
            'prix42' => ['nullable', 'required_if:ciment42,true', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->boolean('ciment32') && ! $this->boolean('ciment42')) {
                    $validator->errors()->add('ciment32', 'Indiquez au moins un type de ciment transporté (CPJ 32.5 ou CPJ 42.5).');

                    return;
                }

                // En modification : le chargement ne peut pas être inférieur à ce qui est déjà commandé.
                $semi = $this->route('semi');

                if (! $semi instanceof Semi) {
                    return;
                }

                $semi->loadMissing('commandes');

                foreach (['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle) {
                    $commande = $semi->quantiteCommandee($type);
                    $charge = $this->boolean('ciment'.$type) ? (int) $this->input('quantite'.$type) : 0;

                    if ($commande > $charge) {
                        $validator->errors()->add(
                            'quantite'.$type,
                            "{$commande} sacs de {$libelle} sont déjà commandés sur ce semi : le chargement ne peut pas être inférieur."
                        );
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'client_id.required' => 'Choisissez le client au nom duquel le bordereau est établi.',
            'client_id.exists' => 'Choisissez un client de votre liste.',
            'quantite32.min' => 'La quantité doit être d\'au moins 1 sac.',
            'quantite42.min' => 'La quantité doit être d\'au moins 1 sac.',
        ];
    }

    public function attributes(): array
    {
        return [
            'numero' => 'numéro du bordereau',
            'client_id' => 'client',
            'date_livraison' => 'date du bordereau',
            'quantite32' => 'quantité CPJ 32.5',
            'prix32' => 'prix cimenterie CPJ 32.5',
            'quantite42' => 'quantité CPJ 42.5',
            'prix42' => 'prix cimenterie CPJ 42.5',
        ];
    }

    /**
     * Données prêtes à enregistrer : la quantité et le prix d'un type non coché sont vidés.
     */
    public function donneesSemi(): array
    {
        $donnees = $this->validated();

        foreach (['32', '42'] as $type) {
            if (! $donnees['ciment'.$type]) {
                $donnees['quantite'.$type] = null;
                $donnees['prix'.$type] = null;
            }
        }

        return $donnees;
    }
}
