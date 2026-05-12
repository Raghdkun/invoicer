<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_their_team_clients(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        $admin = User::factory()->forTeam($teamA)->create();
        Client::factory()->forTeam($teamA)->create(['name' => 'Team A Client']);
        Client::factory()->forTeam($teamB)->create(['name' => 'Team B Client']);

        $response = $this->actingAs($admin)->get(route('clients.index'));

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page->component('clients/index')
                ->where('clients.total', 1)
                ->where('clients.data.0.name', 'Team A Client')
        );
    }

    public function test_admin_can_create_a_client(): void
    {
        $admin = User::factory()->withTeam()->create();

        $this->actingAs($admin)
            ->post(route('clients.store'), [
                'name' => 'Acme Corp',
                'email' => 'billing@acme.test',
                'phone' => '+963 11 1234567',
                'address' => 'Damascus, Syria',
                'notes' => 'Pays in USD',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clients', [
            'name' => 'Acme Corp',
            'team_id' => $admin->team_id,
            'phone' => '+963 11 1234567',
        ]);
    }

    public function test_create_validates_required_fields(): void
    {
        $admin = User::factory()->withTeam()->create();

        $this->actingAs($admin)
            ->post(route('clients.store'), [
                'name' => '',
                'phone' => '',
            ])
            ->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_admin_can_update_their_clients(): void
    {
        $admin = User::factory()->withTeam()->create();
        $client = Client::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->put(route('clients.update', $client), [
                'name' => 'Updated Name',
                'phone' => $client->phone,
            ])
            ->assertRedirect();

        $this->assertSame('Updated Name', $client->fresh()->name);
    }

    public function test_admin_cannot_update_clients_from_another_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $admin = User::factory()->forTeam($teamA)->create();
        $foreignClient = Client::factory()->forTeam($teamB)->create();

        // Tenant scope hides team B's client during route-model binding,
        // so the route resolves to 404 rather than 403.
        $this->actingAs($admin)
            ->put(route('clients.update', $foreignClient), [
                'name' => 'Hacker',
                'phone' => '0000',
            ])
            ->assertNotFound();
    }

    public function test_admin_can_delete_their_client(): void
    {
        $admin = User::factory()->withTeam()->create();
        $client = Client::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted('clients', ['id' => $client->id]);
    }

    public function test_clients_routes_are_blocked_for_client_role(): void
    {
        $team = Team::factory()->create();
        $clientUser = User::factory()->client()->forTeam($team)->create();

        $this->actingAs($clientUser)
            ->get(route('clients.index'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('clients.index'))
            ->assertRedirect(route('login'));
    }

    public function test_index_search_filters_results(): void
    {
        $admin = User::factory()->withTeam()->create();
        Client::factory()->forTeam($admin->team)->create(['name' => 'Findme Co']);
        Client::factory()->forTeam($admin->team)->create(['name' => 'Other Co']);

        $this->actingAs($admin)
            ->get(route('clients.index', ['search' => 'Findme']))
            ->assertInertia(
                fn ($page) => $page->component('clients/index')
                    ->where('clients.total', 1)
                    ->where('clients.data.0.name', 'Findme Co')
            );
    }
}
