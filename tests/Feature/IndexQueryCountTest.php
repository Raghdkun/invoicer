<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Lightweight N+1 regression check. The query count should NOT scale with
 * the number of rows on each index page — eager loads should keep things
 * roughly constant.
 *
 * We use a generous ceiling to avoid flakiness from framework-level queries
 * (auth, sessions, etc.) but tight enough to catch obvious N+1 patterns.
 */
class IndexQueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_index_query_count_is_bounded(): void
    {
        $admin = User::factory()->withTeam()->create();

        Client::factory()->forTeam($admin->team)->count(5)->create();
        for ($i = 0; $i < 8; $i++) {
            $project = Project::factory()->forTeam($admin->team)->create();
            $project->clients()->sync(
                Client::query()->inRandomOrder()->limit(2)->pluck('id'),
            );
            Category::factory()->forProject($project)->count(2)->create();
        }

        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('projects.index'))->assertOk();
        $count = count(DB::getQueryLog());

        $this->assertLessThan(
            20,
            $count,
            "Projects index ran {$count} queries — likely N+1.",
        );
    }

    public function test_invoices_index_query_count_is_bounded(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        Invoice::factory()->forProject($project)->count(10)->create();

        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('invoices.index'))->assertOk();
        $count = count(DB::getQueryLog());

        $this->assertLessThan(15, $count);
    }

    public function test_contracts_index_query_count_is_bounded(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        for ($v = 1; $v <= 10; $v++) {
            Contract::factory()->forProject($project)->create(['version' => $v]);
        }

        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('contracts.index'))->assertOk();
        $count = count(DB::getQueryLog());

        $this->assertLessThan(15, $count);
    }

    public function test_project_show_query_count_is_bounded(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        for ($i = 0; $i < 4; $i++) {
            $cat = Category::factory()->forProject($project)->create();
            Feature::factory()->forCategory($cat)->count(3)->create();
        }
        Invoice::factory()->forProject($project)->count(5)->create();

        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('projects.show', $project))->assertOk();
        $count = count(DB::getQueryLog());

        $this->assertLessThan(
            25,
            $count,
            "Project show ran {$count} queries — likely N+1.",
        );
    }
}
