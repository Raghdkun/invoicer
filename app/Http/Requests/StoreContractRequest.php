<?php

namespace App\Http\Requests;

use App\Models\Contract;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Contract::class, $this->route('project')]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:500000'],
            'contract_template_id' => [
                'nullable',
                'integer',
                Rule::exists('contract_templates', 'id')
                    ->where('team_id', $this->user()->team_id),
            ],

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
