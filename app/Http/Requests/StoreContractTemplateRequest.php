<?php

namespace App\Http\Requests;

use App\Models\ContractTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ContractTemplate::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['required', Rule::in(['en', 'ar', 'mixed'])],
            'body' => ['required', 'string', 'max:200000'],
            'is_default' => ['boolean'],
        ];
    }
}
