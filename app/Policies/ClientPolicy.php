<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Any admin on the user's team may act on clients.
     *
     * Tenant isolation is enforced by the BelongsToTeam global scope on the
     * Client model — a Client from another team will never resolve through
     * route-model binding, so we only need to verify the user role here.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Client $client): bool
    {
        return $user->isAdmin() && $user->team_id === $client->team_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Client $client): bool
    {
        return $user->isAdmin() && $user->team_id === $client->team_id;
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->isAdmin() && $user->team_id === $client->team_id;
    }
}
