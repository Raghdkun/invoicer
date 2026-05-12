<?php

namespace Database\Factories;

use App\Enums\AdjustmentKind;
use App\Enums\AdjustmentStatus;
use App\Models\Adjustment;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Adjustment>
 */
class AdjustmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $word = fake()->word();

        return [
            'kind' => AdjustmentKind::Add,
            'name_en' => 'Extra '.$word,
            'name_ar' => 'إضافة '.$word,
            'description_en' => null,
            'description_ar' => null,
            'price' => fake()->randomFloat(2, 50, 1000),
            'currency' => 'USD',
            'status' => AdjustmentStatus::Proposed,
            'notes' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn () => [
            'project_id' => $project->id,
            'team_id' => $project->team_id,
            'currency' => $project->currency,
        ]);
    }
}
