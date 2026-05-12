<?php

namespace App\Concerns;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes a model to the currently authenticated user's team and
 * auto-fills `team_id` on create when one isn't explicitly provided.
 *
 * Models using this trait must have a `team_id` column.
 */
trait BelongsToTeam
{
    public static function bootBelongsToTeam(): void
    {
        static::creating(function (Model $model): void {
            if (! $model->team_id && auth()->check() && auth()->user()->team_id) {
                $model->team_id = auth()->user()->team_id;
            }
        });

        static::addGlobalScope('team', function (Builder $builder): void {
            if (auth()->check() && auth()->user()->team_id) {
                $builder->where(
                    $builder->getModel()->getTable().'.team_id',
                    auth()->user()->team_id,
                );
            }
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
