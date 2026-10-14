<?php

namespace App\Http\Requests;

use App\Models\Versement;
use Illuminate\Validation\Rule;

class VersementRequest extends FormulaireRequest
{
    public function rules(): array
    {
        $versement = $this->route('versement');

        return [
            'numero_bv' => [
                'required', 'string', 'max:50',
                Rule::unique('versements', 'numero_bv')->where('user_id', $this->user()->id)
                    ->ignore($versement instanceof Versement ? $versement->id : null),
            ],
            'date_versement' => ['required', 'date'],
            'montant' => ['required', 'numeric', 'gt:0'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'numero_bv.unique' => 'Ce numéro de BV est déjà enregistré.',
        ];
    }

    public function attributes(): array
    {
        return [
            'numero_bv' => 'n° du BV',
            'date_versement' => 'date du versement',
            'montant' => 'montant',
            'observation' => 'observation',
        ];
    }
}
