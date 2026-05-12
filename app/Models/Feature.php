<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use App\Enums\FeatureStatus;
use Database\Factories\FeatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'team_id',
    'category_id',
    'name_en',
    'name_ar',
    'description_en',
    'description_ar',
    'price',
    'status',
    'hours',
    'position',
])]
class Feature extends Model
{
    /** @use HasFactory<FeatureFactory> */
    use BelongsToTeam, HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'status' => FeatureStatus::class,
            'hours' => 'integer',
            'position' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
