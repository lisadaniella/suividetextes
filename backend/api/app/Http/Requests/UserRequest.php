<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('user');

        return [
            'nom' => 'required|string|max:100',
            'prenom' => 'nullable|string|max:100',
            'email' => 'required|email|unique:users,email' . ($id ? ",$id" : ''),
            'password' => ($this->isMethod('post') ? 'required|' : 'nullable|') . 'string|min:6',
            'institution_id' => 'nullable|exists:institutions,id',
            'role_id' => 'nullable|exists:roles,id',
        ];
    }
}
