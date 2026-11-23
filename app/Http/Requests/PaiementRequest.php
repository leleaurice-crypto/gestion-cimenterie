<?php

namespace App\Http\Requests;

use App\Models\Paiement;

class PaiementRequest extends FormulaireRequest
{
    protected function prepareForValidation(): void
    {
        // Compte qui ne voit pas les commissions : le champ n'est pas dans le formulaire, la commission
        // déjà prélevée sur ce paiement est conservée (0 pour un nouveau paiement).
        if (! voit_commissions() || ! $this->exists('commission_prelevee')) {
            $paiement = $this->route('paiement');

            $this->merge(['commission_prelevee' => $paiement instanceof Paiement ? $paiement->commission_prelevee : 0]);
        } elseif ($this->input('commission_prelevee') === null || $this->input('commission_prelevee') === '') {
            $this->merge(['commission_prelevee' => 0]);
        }
    }

    public function rules(): array
    {
        return [
            'montant_paye' => ['required', 'numeric', 'min:0'],
            'commission_prelevee' => ['required', 'numeric', 'min:0'],
            'date_paiement' => ['required', 'date'],
            // N° du bordereau de versement bancaire (BV) déposé pour la cimenterie, repris dans le rapport mensuel.
            'numero_bv' => ['nullable', 'string', 'max:50'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'montant_paye' => 'montant payé',
            'commission_prelevee' => 'commission prélevée',
            'date_paiement' => 'date du paiement',
            'numero_bv' => 'n° du BV bancaire',
            'observation' => 'observation',
        ];
    }
}
