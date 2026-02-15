<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CircuitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => 'required|string|max:255',
            'type_texte' => 'required|in:loi,decret,ordonnance',
            'description' => 'nullable|string',
            'actif' => 'sometimes|boolean',
        ];
    }
}
