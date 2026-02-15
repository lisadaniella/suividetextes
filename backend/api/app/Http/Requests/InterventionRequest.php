<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'text_type' => 'required|string',
            'text_id' => 'required|integer',
            'ministry_id' => 'nullable|exists:institutions,id',
            'text_step_id' => 'nullable|exists:etapes_circuits,id',
            'intervention_type' => 'required|string|max:100',
            'status' => 'nullable|string|max:50',
            'comment' => 'nullable|string',
            'user_id' => 'nullable|exists:users,id',
        ];
    }
}
