<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['team_id', 'name', 'description', 'github_url', 'currency'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToTeam, HasFactory, SoftDeletes;

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class)->withTimestamps();
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('position')->orderBy('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderByDesc('issue_date')->orderByDesc('id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(Adjustment::class)->orderByDesc('created_at');
    }

    /**
     * Sum of all feature prices grouped by category. Categories without
     * features yield 0. Computed in PHP so callers control eager loading.
     */
    public function subtotalFor(Category $category): float
    {
        return (float) $category->features->sum('price');
    }

    public function total(): float
    {
        return (float) $this->categories
            ->flatMap(fn (Category $c) => $c->features)
            ->sum('price');
    }
}
