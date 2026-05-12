<?php

namespace App\Policies;

use App\Enums\AdjustmentStatus;
use App\Models\Adjustment;
use App\Models\Project;
use App\Models\User;

class AdjustmentPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $user->isAdmin() && $user->team_id === $project->team_id;
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() && $user->team_id === $project->team_id;
    }

    /**
     * Only proposed adjustments are editable / deletable. Once invoiced or
     * rejected, the row is locked.
     */
    public function update(User $user, Adjustment $adjustment): bool
    {
        return $user->isAdmin()
            && $user->team_id === $adjustment->team_id
            && $adjustment->status === AdjustmentStatus::Proposed;
    }

    public function delete(User $user, Adjustment $adjustment): bool
    {
        return $user->isAdmin()
            && $user->team_id === $adjustment->team_id
            && $adjustment->status === AdjustmentStatus::Proposed;
    }

    public function reject(User $user, Adjustment $adjustment): bool
    {
        return $user->isAdmin()
            && $user->team_id === $adjustment->team_id
            && $adjustment->status === AdjustmentStatus::Proposed;
    }
}
