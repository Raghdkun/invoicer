<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorization is handled by the `signed` route middleware — anyone with a
 * valid signed URL can submit. No user context required.
 */
class StorePortalContractSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
