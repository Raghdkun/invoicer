<?php

namespace App\Policies;

use App\Models\ContractTemplate;
use App\Models\User;

class ContractTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ContractTemplate $template): bool
    {
        return $user->isAdmin() && $user->team_id === $template->team_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ContractTemplate $template): bool
    {
        return $user->isAdmin() && $user->team_id === $template->team_id;
    }

    public function delete(User $user, ContractTemplate $template): bool
    {
        return $user->isAdmin() && $user->team_id === $template->team_id;
    }
}
