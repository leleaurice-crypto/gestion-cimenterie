<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Dépôt facultatif à la banque (BV) saisi avec un paiement ou une commande.
 */
trait ValideDepotBancaire
{
    protected function reglesDepot(?int $saufVersementId = null): array
    {
        return [
            'numero_bv' => [
                'nullable', 'string', 'max:50',
                // Un numéro de BV n'est utilisé qu'une fois.
                Rule::unique('versements', 'numero_bv')->where('user_id', $this->user()->id)->ignore($saufVersementId),
            ],
            'montant_depose' => ['nullable', 'required_with:numero_bv', 'numeric', 'gt:0'],
        ];
    }

    protected function messagesDepot(): array
    {
        return [
            'numero_bv.unique' => 'Ce numéro de BV est déjà enregistré.',
            'montant_depose.required_with' => 'Indiquez le montant déposé à la banque avec ce BV.',
        ];
    }

    protected function attributsDepot(): array
    {
        return [
            'numero_bv' => 'n° du BV',
            'montant_depose' => 'montant déposé',
        ];
    }

    /**
     * @return array{numero_bv: ?string, montant_depose: ?string}
     */
    public function depot(): array
    {
        return [
            'numero_bv' => $this->validated('numero_bv'),
            'montant_depose' => $this->validated('montant_depose'),
        ];
    }
}
