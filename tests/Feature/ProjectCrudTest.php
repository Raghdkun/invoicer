<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_their_team_projects(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $admin = User::factory()->forTeam($teamA)->create();

        Project::factory()->forTeam($teamA)->create(['name' => 'A1']);
        Project::factory()->forTeam($teamB)->create(['name' => 'B1']);

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page->component('projects/index')
                    ->where('projects.total', 1)
                    ->where('projects.data.0.name', 'A1')
            );
    }

    public function test_admin_can_create_a_project_with_clients(): void
    {
        $admin = User::factory()->withTeam()->create();
        $c1 = Client::factory()->forTeam($admin->team)->create();
        $c2 = Client::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->post(route('projects.store'), [
                'name' => 'New SaaS',
                'description' => 'A new SaaS platform',
                'github_url' => 'https://github.com/example/new-saas',
                'currency' => 'USD',
                'client_ids' => [$c1->id, $c2->id],
            ])
            ->assertRedirect();

        $project = Project::firstWhere('name', 'New SaaS');
        $this->assertNotNull($project);
        $this->assertSame($admin->team_id, $project->team_id);
        $this->assertEqualsCanonicalizing(
            [$c1->id, $c2->id],
            $project->clients->pluck('id')->all(),
        );
    }

    public function test_store_rejects_foreign_team_clients(): void
    {
        $admin = User::factory()->withTeam()->create();
        $foreignClient = Client::factory()->create(); // its own team

        $this->actingAs($admin)
            ->post(route('projects.store'), [
                'name' => 'Tries to attach foreigner',
                'client_ids' => [$foreignClient->id],
            ])
            ->assertSessionHasErrors('client_ids.0');
    }

    public function test_show_includes_categories_features_and_totals(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $cat = \App\Models\Category::factory()->forProject($project)->create();
        \App\Models\Feature::factory()->forCategory($cat)->create(['price' => 100]);
        \App\Models\Feature::factory()->forCategory($cat)->create(['price' => 250.50]);

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page->component('projects/show')
                    ->where('total', 350.50)
                    ->where('project.categories.0.features.0.price', '100.00')
            );
    }

    public function test_admin_can_update_a_project_and_resync_clients(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $oldClient = Client::factory()->forTeam($admin->team)->create();
        $newClient = Client::factory()->forTeam($admin->team)->create();
        $project->clients()->sync([$oldClient->id]);

        $this->actingAs($admin)
            ->put(route('projects.update', $project), [
                'name' => 'Renamed',
                'client_ids' => [$newClient->id],
            ])
            ->assertRedirect();

        $this->assertSame('Renamed', $project->fresh()->name);
        $this->assertEqualsCanonicalizing(
            [$newClient->id],
            $project->fresh()->clients->pluck('id')->all(),
        );
    }

    public function test_cross_team_project_resolves_to_404(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $admin = User::factory()->forTeam($teamA)->create();
        $foreign = Project::factory()->forTeam($teamB)->create();

        $this->actingAs($admin)
            ->get(route('projects.show', $foreign))
            ->assertNotFound();
    }

    public function test_admin_can_delete_their_project(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_client_role_cannot_access_projects(): void
    {
        $team = Team::factory()->create();
        $clientUser = User::factory()->client()->forTeam($team)->create();

        $this->actingAs($clientUser)
            ->get(route('projects.index'))
            ->assertForbidden();
    }
}
