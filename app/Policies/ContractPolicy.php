<?php

namespace App\Policies;

use App\Enums\ContractStatus;
use App\Enums\SignerType;
use App\Models\Contract;
use App\Models\Project;
use App\Models\User;

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Contract $contract): bool
    {
        return $user->isAdmin() && $user->team_id === $contract->team_id;
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() && $user->team_id === $project->team_id;
    }

    /**
     * Drafts are editable; everything else is locked.
     */
    public function update(User $user, Contract $contract): bool
    {
        return $user->isAdmin()
            && $user->team_id === $contract->team_id
            && $contract->status === ContractStatus::Draft;
    }

    public function delete(User $user, Contract $contract): bool
    {
        return $user->isAdmin()
            && $user->team_id === $contract->team_id
            && $contract->status === ContractStatus::Draft;
    }

    public function transition(User $user, Contract $contract): bool
    {
        return $user->isAdmin() && $user->team_id === $contract->team_id;
    }

    /**
     * Admin can sign as the service provider while the contract is past Draft
     * and not yet admin-signed.
     */
    public function signAsAdmin(User $user, Contract $contract): bool
    {
        return $user->isAdmin()
            && $user->team_id === $contract->team_id
            && ! in_array($contract->status, [ContractStatus::Draft, ContractStatus::Void], true)
            && $contract->signatures()->where('signer_type', SignerType::Admin->value)->doesntExist();
    }
}
