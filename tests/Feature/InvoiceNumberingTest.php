<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceNumberingTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_number_for_year_is_001(): void
    {
        $team = Team::factory()->create();
        $this->actingAs(User::factory()->forTeam($team)->create());

        $this->assertSame('INV-2026-001', Invoice::nextNumberFor($team->id, 2026));
    }

    public function test_numbers_increment_within_team_and_year(): void
    {
        $team = Team::factory()->create();
        $this->actingAs(User::factory()->forTeam($team)->create());
        $project = Project::factory()->forTeam($team)->create();

        Invoice::factory()->forProject($project)->create(['number' => 'INV-2026-001', 'issue_date' => '2026-01-01']);
        Invoice::factory()->forProject($project)->create(['number' => 'INV-2026-002', 'issue_date' => '2026-01-15']);

        $this->assertSame('INV-2026-003', Invoice::nextNumberFor($team->id, 2026));
    }

    public function test_numbers_reset_per_year(): void
    {
        $team = Team::factory()->create();
        $this->actingAs(User::factory()->forTeam($team)->create());
        $project = Project::factory()->forTeam($team)->create();

        Invoice::factory()->forProject($project)->create(['number' => 'INV-2025-009']);

        $this->assertSame('INV-2026-001', Invoice::nextNumberFor($team->id, 2026));
    }

    public function test_numbers_are_isolated_per_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $adminA = User::factory()->forTeam($teamA)->create();
        $projectA = Project::factory()->forTeam($teamA)->create();

        $this->actingAs($adminA);
        Invoice::factory()->forProject($projectA)->create(['number' => 'INV-2026-001']);
        Invoice::factory()->forProject($projectA)->create(['number' => 'INV-2026-002']);

        // Team B should start at 001 regardless of team A's count
        $this->assertSame('INV-2026-001', Invoice::nextNumberFor($teamB->id, 2026));
    }
}
