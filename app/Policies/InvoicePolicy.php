<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() && $user->team_id === $invoice->team_id;
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() && $user->team_id === $project->team_id;
    }

    /**
     * Drafts are mutable; everything else is locked.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin()
            && $user->team_id === $invoice->team_id
            && $invoice->status === InvoiceStatus::Draft;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin()
            && $user->team_id === $invoice->team_id
            && $invoice->status === InvoiceStatus::Draft;
    }

    public function transition(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() && $user->team_id === $invoice->team_id;
    }
}
