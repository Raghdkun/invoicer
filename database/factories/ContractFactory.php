<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => 1,
            'title' => 'Software Development Agreement',
            'body' => '<p>Contract body</p>',
            'status' => ContractStatus::Draft,
            'dev_team_name' => fake()->company(),
            'dev_team_email' => fake()->safeEmail(),
            'dev_team_phone' => fake()->phoneNumber(),
            'dev_team_address' => fake()->address(),
            'client_name' => fake()->name(),
            'client_phone' => fake()->phoneNumber(),
            'client_address' => fake()->address(),
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn () => [
            'project_id' => $project->id,
            'team_id' => $project->team_id,
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn () => ['status' => ContractStatus::Sent]);
    }
}
