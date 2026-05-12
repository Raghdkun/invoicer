<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Feature;
use App\Models\User;

class FeaturePolicy
{
    public function create(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->team_id === $category->team_id;
    }

    public function update(User $user, Feature $feature): bool
    {
        return $user->isAdmin() && $user->team_id === $feature->team_id;
    }

    public function delete(User $user, Feature $feature): bool
    {
        return $user->isAdmin() && $user->team_id === $feature->team_id;
    }
}
