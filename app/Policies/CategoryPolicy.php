<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;

class CategoryPolicy
{
    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() && $user->team_id === $project->team_id;
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->team_id === $category->team_id;
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->team_id === $category->team_id;
    }
}
