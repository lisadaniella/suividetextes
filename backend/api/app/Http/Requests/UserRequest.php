<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = is_object($user) ? ($user->id ?? null) : $user;

        return [
            'nom' => 'required|string|max:100',
            'prenom' => 'nullable|string|max:100',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => ($this->isMethod('post') ? 'required|' : 'nullable|') . 'string|min:6',
            'institution_id' => 'nullable|exists:institutions,id',
            'role_id' => 'nullable|exists:roles,id',
            'is_supra_admin' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.max' => 'Le nom ne doit pas depasser 100 caracteres.',
            'prenom.max' => 'Le prenom ne doit pas depasser 100 caracteres.',
            'email.required' => 'L email est obligatoire.',
            'email.email' => 'Merci de saisir une adresse email valide.',
            'email.unique' => 'Cet email existe deja. Merci d en choisir un autre.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 6 caracteres.',
            'institution_id.exists' => 'Institution invalide.',
            'role_id.exists' => 'Role invalide.',
            'is_supra_admin.boolean' => 'Valeur supra admin invalide.',
        ];
    }
}
