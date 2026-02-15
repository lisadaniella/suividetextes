<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EtapeCircuitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'circuit_id' => 'required|exists:circuits,id',
            'ordre' => 'required|integer',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'obligatoire' => 'sometimes|boolean',
            'peut_retourner' => 'sometimes|boolean',
        ];
    }
}
