<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'numero_loi' => 'required|string|max:100',
            'numero_article' => 'nullable|string|max:50',
            'chapitre' => 'nullable|string|max:255',
            'titre' => 'required|string|max:255',
            'contenu' => 'required|string',
            'date_publication' => 'nullable|date',
            'institution_id' => 'required|exists:institutions,id',
            'circuit_id' => 'required|exists:circuits,id',
            'etat' => 'nullable|string|max:50',
        ];
    }
}
