<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HistoriqueEtapeTexteRequest extends FormRequest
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
            'action' => 'required|string|max:255',
            'text_step_id' => 'nullable|exists:etapes_circuits,id',
            'ministry_id' => 'nullable|exists:institutions,id',
            'user_id' => 'nullable|exists:users,id',
            'details' => 'nullable|string',
        ];
    }
}
