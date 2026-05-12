<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreContractSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('signAsAdmin', $this->route('contract')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'signer_name' => ['required', 'string', 'max:255'],
            'signature_image' => [
                'required',
                'string',
                'starts_with:data:image/',
                'max:2000000',
            ],
        ];
    }
}
