<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrdonnanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isStore = $this->isMethod('post');

        return [
            'numero_ordonnance' => ($isStore ? 'nullable' : 'required') . '|string|max:100',
            'objet' => 'required|string|max:255',
            'contenu' => 'nullable|string',
            'date_signature' => 'nullable|date',
            'date_publication' => 'nullable|date',
            'institution_id' => 'nullable|exists:institutions,id',
            'circuit_id' => 'nullable|exists:circuits,id',
            'etat' => 'nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'exists' => 'La valeur sélectionnée pour :attribute est invalide.',
            'date' => 'Le champ :attribute doit être une date valide.',
            'max' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
        ];
    }

    public function attributes(): array
    {
        return [
            'numero_ordonnance' => 'numéro de l\'ordonnance',
            'objet' => 'objet',
            'contenu' => 'contenu',
            'institution_id' => 'institution',
            'circuit_id' => 'circuit',
            'date_signature' => 'date de signature',
            'date_publication' => 'date de publication',
            'etat' => 'état',
        ];
    }
}
