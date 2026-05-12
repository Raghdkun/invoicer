<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Invoice;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'INV-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'type' => InvoiceType::Initial,
            'status' => InvoiceStatus::Draft,
            'currency' => 'USD',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'total' => 1000,
            'issue_date' => now()->toDateString(),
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

    public function sent(): static
    {
        return $this->state(fn () => ['status' => InvoiceStatus::Sent]);
    }
}
