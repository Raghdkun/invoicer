<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_team_profile_settings(): void
    {
        $admin = User::factory()->withTeam()->create();

        $this->actingAs($admin)
            ->get(route('team.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('settings/team'));
    }

    public function test_admin_can_update_team_profile(): void
    {
        $admin = User::factory()->withTeam()->create();

        $this->actingAs($admin)
            ->patch(route('team.update'), [
                'name' => $admin->team->name,
                'profile_legal_name' => 'PNE United LLC',
                'profile_email' => 'pmd@pneunited.com',
                'profile_phone' => '+963 11 555 0101',
                'profile_address' => 'Damascus, Syria',
            ])
            ->assertRedirect();

        $this->assertSame('PNE United LLC', $admin->team->fresh()->profile_legal_name);
        $this->assertSame('pmd@pneunited.com', $admin->team->fresh()->profile_email);
    }

    public function test_client_role_is_blocked_from_team_settings(): void
    {
        $team = Team::factory()->create();
        $clientUser = User::factory()->client()->forTeam($team)->create();

        $this->actingAs($clientUser)
            ->get(route('team.edit'))
            ->assertForbidden();
    }
}
