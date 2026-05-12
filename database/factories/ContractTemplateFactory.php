<?php

namespace Database\Factories;

use App\Models\ContractTemplate;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractTemplate>
 */
class ContractTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => fake()->randomElement(['NDA', 'Service Agreement', 'Retainer']),
            'locale' => 'en',
            'body' => '<h1>{{ project.name }}</h1><p>Contract body for {{ client.name }}.</p>',
            'is_default' => false,
        ];
    }

    public function forTeam(Team $team): static
    {
        return $this->state(fn () => ['team_id' => $team->id]);
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
