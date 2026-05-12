<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use App\Enums\ContractStatus;
use App\Enums\SignerType;
use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'team_id',
    'project_id',
    'contract_template_id',
    'version',
    'title',
    'body',
    'status',
    'dev_team_name',
    'dev_team_email',
    'dev_team_phone',
    'dev_team_address',
    'client_name',
    'client_phone',
    'client_address',
])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use BelongsToTeam, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ContractStatus::class,
            'version' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ContractTemplate::class, 'contract_template_id');
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(ContractSignature::class);
    }

    public function signatureBy(SignerType $type): ?ContractSignature
    {
        return $this->signatures->firstWhere('signer_type', $type->value);
    }

    /**
     * Recompute status from current signatures. Void stays void.
     */
    public function recomputeStatusFromSignatures(): void
    {
        if ($this->status === ContractStatus::Void) {
            return;
        }

        $adminSigned = $this->signatures()
            ->where('signer_type', SignerType::Admin->value)
            ->exists();
        $clientSigned = $this->signatures()
            ->where('signer_type', SignerType::Client->value)
            ->exists();

        $this->status = match (true) {
            $adminSigned && $clientSigned => ContractStatus::FullySigned,
            $adminSigned || $clientSigned => ContractStatus::PartiallySigned,
            $this->status === ContractStatus::Sent => ContractStatus::Sent,
            default => ContractStatus::Draft,
        };

        $this->save();
    }

    public static function nextVersionFor(int $projectId): int
    {
        $max = static::query()
            ->where('project_id', $projectId)
            ->max('version');

        return ((int) $max) + 1;
    }
}
