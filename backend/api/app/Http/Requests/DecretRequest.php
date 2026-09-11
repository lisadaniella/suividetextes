<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecretRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isStore = $this->isMethod('post');
        $fileRule = $isStore ? 'required' : 'nullable';

        return [
            'numero_decret' => ($isStore ? 'nullable' : 'required') . '|string|max:100',
            'objet' => 'required|string|max:255',
            'contenu' => 'nullable|string',
            'date_signature' => 'nullable|date',
            'date_publication' => 'nullable|date',
            'institution_id' => 'nullable|exists:institutions,id',
            'circuit_id' => 'nullable|exists:circuits,id',
            'etat' => 'nullable|string|max:50',
            'type_decret' => 'nullable|in:decret,arrete',
            // Documents obligatoires à l'initiation d'un texte
            'document' => $fileRule . '|file|max:20480',
            'expose_motifs' => $fileRule . '|file|max:20480',
            'fiche_circulaire' => $fileRule . '|file|max:20480',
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
            'numero_decret' => 'numéro de l\'arrêté',
            'objet' => 'objet',
            'contenu' => 'contenu',
            'institution_id' => 'institution',
            'circuit_id' => 'circuit',
            'date_signature' => 'date de signature',
            'date_publication' => 'date de publication',
            'etat' => 'état',
            'type_decret' => 'type (décret ou arrêté)',
            'document' => 'document principal',
            'expose_motifs' => 'exposé des motifs',
            'fiche_circulaire' => 'fiche circulaire',
        ];
    }
}
