<?php

namespace App\Http\Requests;

use App\Models\Paiement;

class PaiementRequest extends FormulaireRequest
{
    use ValideDepotBancaire;

    public function rules(): array
    {
        $paiement = $this->route('paiement');

        return [
            'montant_paye' => ['required', 'numeric', 'gt:0'],
            'date_paiement' => ['required', 'date'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ] + $this->reglesDepot($paiement instanceof Paiement ? $paiement->versement?->id : null);
    }

    public function messages(): array
    {
        return parent::messages() + $this->messagesDepot();
    }

    public function attributes(): array
    {
        return [
            'montant_paye' => 'montant payé',
            'date_paiement' => 'date du paiement',
            'observation' => 'observation',
        ] + $this->attributsDepot();
    }
}
