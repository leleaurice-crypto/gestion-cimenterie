<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base des formulaires de l'application : messages d'erreur en français.
 */
abstract class FormulaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'required_if' => 'Le champ « :attribute » est obligatoire pour ce type de ciment.',
            'string' => 'Le champ « :attribute » doit être un texte.',
            'max.string' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.',
            'numeric' => 'Le champ « :attribute » doit être un nombre.',
            'integer' => 'Le champ « :attribute » doit être un nombre entier.',
            'min.numeric' => 'Le champ « :attribute » doit être supérieur ou égal à :min.',
            'max.numeric' => 'Le champ « :attribute » ne doit pas dépasser :max.',
            'gt.numeric' => 'Le champ « :attribute » doit être supérieur à :value.',
            'date' => 'Le champ « :attribute » doit être une date valide.',
            'before_or_equal' => 'Le champ « :attribute » ne peut pas être dans le futur.',
            'exists' => 'La valeur choisie pour « :attribute » est invalide.',
            'unique' => 'Ce « :attribute » est déjà utilisé.',
            'email' => 'Le champ « :attribute » doit être une adresse e-mail valide.',
            'confirmed' => 'La confirmation du « :attribute » ne correspond pas.',
            'current_password' => 'Le mot de passe actuel est incorrect.',
            'min.string' => 'Le champ « :attribute » doit contenir au moins :min caractères.',
        ];
    }
}
