<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'   => 'sometimes|required|exists:users,id',
            'text_type' => 'nullable|string',
            'text_id'   => 'nullable|integer',
            'title'     => 'sometimes|required|string|max:255',
            'message'   => 'nullable|string',
            'is_read'   => 'sometimes|boolean',
        ];
    }
}
