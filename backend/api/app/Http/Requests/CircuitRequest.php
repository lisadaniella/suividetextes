<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CircuitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $circuitId = $this->route('circuit') ?? $this->route('id');

        return [
            'nom' => 'required|string|max:255',
            'type_texte' => [
                'required',
                'in:loi,decret,ordonnance',
                Rule::unique('circuits', 'type_texte')->ignore($circuitId),
            ],
            'description' => 'nullable|string',
            'actif' => 'sometimes|boolean',
        ];
    }
}
