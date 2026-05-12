<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Backend', 'Frontend', 'Mobile', 'Design', 'Infrastructure', 'QA',
            ]),
            'description' => fake()->optional()->sentence(),
            'position' => 0,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn () => [
            'project_id' => $project->id,
            'team_id' => $project->team_id,
        ]);
    }
}
