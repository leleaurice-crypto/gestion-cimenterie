<?php

namespace App\Http\Requests;

class ClientRequest extends FormulaireRequest
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'string', 'max:30'],
            'quartier' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => 'nom',
            'telephone' => 'téléphone',
            'quartier' => 'quartier',
        ];
    }
}
