<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('contract')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:500000'],

            'dev_team_name' => ['required', 'string', 'max:255'],
            'dev_team_email' => ['nullable', 'email', 'max:255'],
            'dev_team_phone' => ['nullable', 'string', 'max:50'],
            'dev_team_address' => ['nullable', 'string', 'max:2000'],

            'client_name' => ['required', 'string', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:50'],
            'client_address' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
