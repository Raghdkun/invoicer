<?php

namespace Tests\Feature;

use App\Enums\FeatureStatus;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFeatureCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_category_in_their_project(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->post(route('projects.categories.store', $project), [
                'name' => 'Backend',
                'description' => 'Server-side work',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'project_id' => $project->id,
            'team_id' => $project->team_id,
            'name' => 'Backend',
            'position' => 0,
        ]);
    }

    public function test_category_positions_increment_per_project(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();

        $this->actingAs($admin)
            ->post(route('projects.categories.store', $project), ['name' => 'A']);
        $this->actingAs($admin)
            ->post(route('projects.categories.store', $project), ['name' => 'B']);

        $positions = $project->categories()->orderBy('position')->pluck('position', 'name')->all();
        $this->assertSame(['A' => 0, 'B' => 1], $positions);
    }

    public function test_cannot_create_category_in_another_teams_project(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();
        $admin = User::factory()->forTeam($teamA)->create();
        $foreignProject = Project::factory()->forTeam($teamB)->create();

        $this->actingAs($admin)
            ->post(route('projects.categories.store', $foreignProject), ['name' => 'X'])
            ->assertNotFound();
    }

    public function test_admin_can_update_a_category(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create(['name' => 'Old']);

        $this->actingAs($admin)
            ->patch(route('projects.categories.update', [$project, $category]), [
                'name' => 'New',
                'description' => 'updated',
            ])
            ->assertRedirect();

        $this->assertSame('New', $category->fresh()->name);
    }

    public function test_admin_can_delete_a_category_cascading_features(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($category)->create();

        $this->actingAs($admin)
            ->delete(route('projects.categories.destroy', [$project, $category]))
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('features', ['id' => $feature->id]);
    }

    public function test_admin_can_create_a_bilingual_feature(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->post(route('projects.categories.features.store', [$project, $category]), [
                'name_en' => 'Login flow',
                'name_ar' => 'تدفق تسجيل الدخول',
                'description_en' => 'Email + password authentication',
                'description_ar' => 'مصادقة البريد الإلكتروني وكلمة المرور',
                'price' => 500.00,
                'status' => 'approved',
                'hours' => 16,
            ])
            ->assertRedirect();

        $feature = Feature::firstWhere('name_en', 'Login flow');
        $this->assertNotNull($feature);
        $this->assertSame('تدفق تسجيل الدخول', $feature->name_ar);
        $this->assertSame(FeatureStatus::Approved, $feature->status);
        $this->assertSame(16, $feature->hours);
        $this->assertSame($category->id, $feature->category_id);
        $this->assertSame($admin->team_id, $feature->team_id);
    }

    public function test_feature_create_requires_both_languages_and_price(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();

        $this->actingAs($admin)
            ->post(route('projects.categories.features.store', [$project, $category]), [
                'name_en' => 'Has only English',
            ])
            ->assertSessionHasErrors(['name_ar', 'price']);
    }

    public function test_feature_update_can_change_status_and_price(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($category)->create([
            'status' => FeatureStatus::Proposed,
            'price' => 100,
        ]);

        $this->actingAs($admin)
            ->patch(route('projects.categories.features.update', [$project, $category, $feature]), [
                'name_en' => $feature->name_en,
                'name_ar' => $feature->name_ar,
                'price' => 250,
                'status' => 'done',
            ])
            ->assertRedirect();

        $fresh = $feature->fresh();
        $this->assertSame(FeatureStatus::Done, $fresh->status);
        $this->assertSame('250.00', $fresh->price);
    }

    public function test_mismatched_category_project_returns_404(): void
    {
        $admin = User::factory()->withTeam()->create();
        $projectA = Project::factory()->forTeam($admin->team)->create();
        $projectB = Project::factory()->forTeam($admin->team)->create();
        $categoryOfB = Category::factory()->forProject($projectB)->create();

        $this->actingAs($admin)
            ->patch(route('projects.categories.update', [$projectA, $categoryOfB]), [
                'name' => 'cross',
            ])
            ->assertNotFound();
    }

    public function test_admin_can_delete_a_feature(): void
    {
        $admin = User::factory()->withTeam()->create();
        $project = Project::factory()->forTeam($admin->team)->create();
        $category = Category::factory()->forProject($project)->create();
        $feature = Feature::factory()->forCategory($category)->create();

        $this->actingAs($admin)
            ->delete(route('projects.categories.features.destroy', [$project, $category, $feature]))
            ->assertRedirect();

        $this->assertDatabaseMissing('features', ['id' => $feature->id]);
    }
}
