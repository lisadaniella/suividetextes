<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentRequest extends FormRequest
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
            'text_step_id' => 'nullable|exists:etapes_circuits,id',
            'name' => 'required|string|max:255',
            'file_path' => 'required|string|max:1024',
            'file_type' => 'nullable|string|max:100',
            'is_signed' => 'sometimes|boolean',
            'signed_at' => 'nullable|date',
            'uploaded_by' => 'nullable|exists:users,id',
        ];
    }
}
