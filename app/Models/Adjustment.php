<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use App\Enums\AdjustmentKind;
use App\Enums\AdjustmentStatus;
use Database\Factories\AdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'team_id',
    'project_id',
    'source_feature_id',
    'invoice_id',
    'kind',
    'name_en',
    'name_ar',
    'description_en',
    'description_ar',
    'price',
    'currency',
    'status',
    'notes',
])]
class Adjustment extends Model
{
    /** @use HasFactory<AdjustmentFactory> */
    use BelongsToTeam, HasFactory;

    protected function casts(): array
    {
        return [
            'kind' => AdjustmentKind::class,
            'status' => AdjustmentStatus::class,
            'price' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function sourceFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'source_feature_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isEditable(): bool
    {
        return $this->status === AdjustmentStatus::Proposed;
    }
}
