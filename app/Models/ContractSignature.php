<?php

namespace App\Models;

use App\Enums\SignerType;
use Database\Factories\ContractSignatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'contract_id',
    'signer_type',
    'signer_name',
    'signature_image',
    'signed_at',
    'ip_address',
    'user_agent',
])]
class ContractSignature extends Model
{
    /** @use HasFactory<ContractSignatureFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'signer_type' => SignerType::class,
            'signed_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
