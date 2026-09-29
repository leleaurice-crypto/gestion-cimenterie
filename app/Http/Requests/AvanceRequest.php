<?php

namespace App\Http\Requests;

class AvanceRequest extends FormulaireRequest
{
    public function rules(): array
    {
        return [
            'montant' => ['required', 'numeric', 'gt:0'],
            'date_avance' => ['required', 'date'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'montant' => 'montant de l\'avance',
            'date_avance' => 'date de l\'avance',
            'observation' => 'observation',
        ];
    }
}
