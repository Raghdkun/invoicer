<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'github_url' => ['nullable', 'url', 'max:500'],
            'currency' => ['nullable', 'string', Rule::in(\App\Support\Currencies::codes())],
            'client_ids' => ['array'],
            'client_ids.*' => [
                'integer',
                Rule::exists('clients', 'id')->where('team_id', $this->user()->team_id),
            ],
        ];
    }
}
