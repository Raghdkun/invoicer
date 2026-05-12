<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTeamProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'profile_legal_name' => ['nullable', 'string', 'max:255'],
            'profile_email' => ['nullable', 'email', 'max:255'],
            'profile_phone' => ['nullable', 'string', 'max:50'],
            'profile_address' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
