<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_renders_inertia_error_page(): void
    {
        $admin = User::factory()->withTeam()->create();
        $foreignProject = Project::factory()
            ->forTeam(Team::factory()->create())
            ->create();

        $this->actingAs($admin)
            ->get(route('projects.show', $foreignProject))
            ->assertNotFound()
            ->assertInertia(
                fn ($page) => $page->component('errors/generic')
                    ->where('status', 404),
            );
    }

    public function test_403_renders_inertia_error_page(): void
    {
        $team = Team::factory()->create();
        $clientUser = User::factory()->client()->forTeam($team)->create();

        $this->actingAs($clientUser)
            ->get(route('projects.index'))
            ->assertForbidden()
            ->assertInertia(
                fn ($page) => $page->component('errors/generic')
                    ->where('status', 403),
            );
    }

    public function test_portal_routes_skip_the_app_error_wrapper(): void
    {
        // Portal URL without a valid signature → 403 from `signed` middleware.
        // Should NOT render the admin app shell — clients shouldn't see it.
        $response = $this->get('/portal/projects/1');
        $response->assertForbidden();
        // Inertia component header is only set when the response went through
        // the Inertia rendering pipeline. Portal 403s skip it.
        $this->assertNull($response->headers->get('X-Inertia'));
    }
}
