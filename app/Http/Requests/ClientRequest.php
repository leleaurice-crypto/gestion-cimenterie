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
            'prix32' => ['nullable', 'numeric', 'min:0'],
            'prix42' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => 'nom',
            'telephone' => 'téléphone',
            'quartier' => 'quartier',
            'prix32' => 'prix du 32.5',
            'prix42' => 'prix du 42.5',
        ];
    }
}
