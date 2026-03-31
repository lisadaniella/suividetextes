<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $institution = $this->route('institution');
        $institutionId = is_object($institution) ? ($institution->id ?? null) : $institution;

        return [
            'nom' => 'required|string|max:255',
            'sigle' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('institutions', 'sigle')->ignore($institutionId),
            ],
            'type' => 'nullable|in:institution,ministere',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de l\'institution est obligatoire.',
            'nom.max' => 'Le nom de l\'institution ne doit pas dépasser 255 caractères.',
            'sigle.max' => 'Le sigle ne doit pas dépasser 50 caractères.',
            'sigle.unique' => 'Ce sigle existe déjà. Merci d\'en choisir un autre.',
            'type.in' => 'Le type doit être institution ou ministere.',
        ];
    }
}
