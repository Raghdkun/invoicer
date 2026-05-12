<?php

namespace Tests\Feature;

use App\Enums\AdjustmentKind;
use App\Enums\AdjustmentStatus;
use App\Models\Adjustment;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdjustmentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_record_an_add_adjustment(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->post(route('projects.adjustments.store', $project), [
                'kind' => 'add',
                'name_en' => 'Extra dashboard widget',
                'name_ar' => 'عنصر إضافي',
                'price' => 250,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('adjustments', [
            'project_id' => $project->id,
            'team_id' => $project->team_id,
            'kind' => 'add',
            'status' => 'proposed',
            'name_en' => 'Extra dashboard widget',
            'price' => '250.00',
        ]);
    }

    public function test_modify_and_remove_kinds_accept_a_source_feature(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($category)->create([
            'name_en' => 'Login flow',
            'name_ar' => 'تدفق تسجيل الدخول',
            'price' => 500,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.adjustments.store', $project), [
                'kind' => 'modify',
                'source_feature_id' => $feature->id,
                'name_en' => 'Login flow — add OAuth',
                'name_ar' => 'تدفق تسجيل الدخول — إضافة OAuth',
                'price' => 200,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('adjustments', [
            'kind' => 'modify',
            'source_feature_id' => $feature->id,
            'price' => '200.00',
        ]);

        $this->actingAs($admin)
            ->post(route('projects.adjustments.store', $project), [
                'kind' => 'remove',
                'source_feature_id' => $feature->id,
                'name_en' => 'Remove login flow',
                'name_ar' => 'إزالة تدفق تسجيل الدخول',
                'price' => -500,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('adjustments', [
            'kind' => 'remove',
            'source_feature_id' => $feature->id,
            'price' => '-500.00',
        ]);
    }

    public function test_add_kind_rejects_a_source_feature(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($category)->create();

        $this->actingAs($admin)
            ->post(route('projects.adjustments.store', $project), [
                'kind' => 'add',
                'source_feature_id' => $feature->id,
                'name_en' => 'x',
                'name_ar' => 'x',
                'price' => 100,
            ])
            ->assertSessionHasErrors('source_feature_id');
    }

    public function test_source_feature_from_another_project_is_rejected(): void
    {
        $admin = User::factory()->withTeam()->create();
        $projectA = Project::factory()->forTeam($admin->team)->create();
        $projectB = Project::factory()->forTeam($admin->team)->create();
        $featureOfB = Feature::factory()->forCategory(
            Category::factory()->forProject($projectB)->create(),
        )->create();

        $this->actingAs($admin)
            ->post(route('projects.adjustments.store', $projectA), [
                'kind' => 'modify',
                'source_feature_id' => $featureOfB->id,
                'name_en' => 'cross',
                'name_ar' => 'cross',
                'price' => 100,
            ])
            ->assertSessionHasErrors('source_feature_id');
    }

    public function test_admin_can_update_a_proposed_adjustment(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $adjustment = Adjustment::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->patch(route('projects.adjustments.update', [$project, $adjustment]), [
                'name_en' => 'Updated',
                'name_ar' => 'محدث',
                'price' => 999,
            ])
            ->assertRedirect();

        $this->assertSame('Updated', $adjustment->fresh()->name_en);
        $this->assertSame('999.00', $adjustment->fresh()->price);
    }

    public function test_invoiced_adjustment_is_immutable(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $adjustment = Adjustment::factory()->forProject($project)->create([
            'status' => AdjustmentStatus::Invoiced,
        ]);

        $this->actingAs($admin)
            ->patch(route('projects.adjustments.update', [$project, $adjustment]), [
                'name_en' => 'Hack',
                'name_ar' => 'Hack',
                'price' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('projects.adjustments.destroy', [$project, $adjustment]))
            ->assertForbidden();
    }

    public function test_admin_can_reject_a_proposed_adjustment(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $adjustment = Adjustment::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->post(route('projects.adjustments.reject', [$project, $adjustment]))
            ->assertRedirect();

        $this->assertSame(AdjustmentStatus::Rejected, $adjustment->fresh()->status);
    }

    public function test_admin_cannot_record_adjustments_on_other_teams_projects(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $adminA = User::factory()->forTeam($teamA)->create();
        $foreignProject = Project::factory()->forTeam($teamB)->create();

        $this->actingAs($adminA)
            ->post(route('projects.adjustments.store', $foreignProject), [
                'kind' => 'add',
                'name_en' => 'x',
                'name_ar' => 'x',
                'price' => 100,
            ])
            ->assertNotFound();
    }

    public function test_mismatched_project_adjustment_returns_404(): void
    {
        $admin = User::factory()->withTeam()->create();
        $projectA = Project::factory()->forTeam($admin->team)->create();
        $projectB = Project::factory()->forTeam($admin->team)->create();
        $adjustmentOfB = Adjustment::factory()->forProject($projectB)->create();

        $this->actingAs($admin)
            ->patch(route('projects.adjustments.update', [$projectA, $adjustmentOfB]), [
                'name_en' => 'x',
                'name_ar' => 'x',
                'price' => 100,
            ])
            ->assertNotFound();
    }
}
