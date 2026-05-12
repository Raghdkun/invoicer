<?php

namespace Tests\Feature;

use App\Models\ContractTemplate;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractTemplateCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_template(): void
    {
        $admin = User::factory()->withTeam()->create();

        $this->actingAs($admin)
            ->post(route('contract-templates.store'), [
                'name' => 'NDA',
                'locale' => 'en',
                'body' => '<p>{{ project.name }}</p>',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('contract_templates', [
            'team_id' => $admin->team_id,
            'name' => 'NDA',
            'is_default' => false,
        ]);
    }

    public function test_setting_a_template_default_unmarks_others_in_the_team(): void
    {
        $admin = User::factory()->withTeam()->create();
        $existing = ContractTemplate::factory()
            ->forTeam($admin->team)
            ->default()
            ->create(['name' => 'Old default']);

        $this->actingAs($admin)
            ->post(route('contract-templates.store'), [
                'name' => 'New default',
                'locale' => 'en',
                'body' => '<p>body</p>',
                'is_default' => true,
            ])
            ->assertRedirect();

        $this->assertFalse($existing->fresh()->is_default);
        $this->assertTrue(ContractTemplate::where('name', 'New default')->first()->is_default);
    }

    public function test_admin_cannot_see_other_teams_templates(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $adminA = User::factory()->forTeam($teamA)->create();

        ContractTemplate::factory()->forTeam($teamA)->create(['name' => 'Mine']);
        ContractTemplate::factory()->forTeam($teamB)->create(['name' => 'Theirs']);

        $this->actingAs($adminA)
            ->get(route('contract-templates.index'))
            ->assertInertia(fn ($page) => $page->component('contract-templates/index')
                ->where('templates.0.name', 'Mine')
                ->has('templates', 1));
    }

    public function test_admin_can_update_and_delete_templates(): void
    {
        $admin = User::factory()->withTeam()->create();
        $template = ContractTemplate::factory()->forTeam($admin->team)->create(['name' => 'Old']);

        $this->actingAs($admin)
            ->put(route('contract-templates.update', $template), [
                'name' => 'New',
                'locale' => 'en',
                'body' => '<p>updated</p>',
            ])
            ->assertRedirect();

        $this->assertSame('New', $template->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('contract-templates.destroy', $template))
            ->assertRedirect();

        $this->assertDatabaseMissing('contract_templates', ['id' => $template->id]);
    }

    public function test_client_role_blocked_from_contract_templates(): void
    {
        $team = Team::factory()->create();
        $clientUser = User::factory()->client()->forTeam($team)->create();

        $this->actingAs($clientUser)
            ->get(route('contract-templates.index'))
            ->assertForbidden();
    }
}
