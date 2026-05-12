<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_a_user_provisions_their_team_and_admin_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Raghd Owner',
            'email' => 'owner@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::firstWhere('email', 'owner@example.com');

        $this->assertNotNull($user);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->team_id);
        $this->assertTrue($user->isAdmin());

        $team = $user->team;
        $this->assertSame($user->id, $team->owner_id);
        $this->assertSame("Raghd Owner's Team", $team->name);
        $this->assertNotEmpty($team->slug);
    }

    public function test_team_slugs_are_unique_across_identical_names(): void
    {
        $a = Team::create(['name' => 'Same Name']);
        $b = Team::create(['name' => 'Same Name']);

        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_user_factory_withTeam_state_provisions_and_owns_a_team(): void
    {
        $user = User::factory()->withTeam()->create();

        $this->assertNotNull($user->team_id);
        $this->assertSame($user->id, $user->team->owner_id);
    }

    public function test_user_factory_default_creates_user_without_a_team(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->team_id);
    }

    public function test_user_factory_for_team_attaches_to_existing_team(): void
    {
        $team = Team::factory()->create();
        $user = User::factory()->forTeam($team)->create();

        $this->assertSame($team->id, $user->team_id);
    }

    public function test_admin_middleware_allows_admin_and_blocks_client(): void
    {
        \Illuminate\Support\Facades\Route::middleware(['web', 'auth', 'admin'])
            ->get('__test-admin-only', fn () => 'ok');

        $team = Team::factory()->create();
        $admin = User::factory()->forTeam($team)->create();
        $client = User::factory()->client()->forTeam($team)->create();

        $this->actingAs($admin)
            ->get('/__test-admin-only')
            ->assertOk();

        $this->actingAs($client)
            ->get('/__test-admin-only')
            ->assertForbidden();
    }
}
