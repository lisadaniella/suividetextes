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
        return [
            'numero_ordonnance' => 'required|string|max:100',
            'objet' => 'nullable|string|max:255',
            'contenu' => 'required|string',
            'date_signature' => 'nullable|date',
            'date_publication' => 'nullable|date',
            'institution_id' => 'nullable|exists:institutions,id',
            'circuit_id' => 'nullable|exists:circuits,id',
            'etat' => 'nullable|string|max:50',
        ];
    }
}
