<?php

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Models\Invoice;
use App\Models\Milestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Upfront', 'Midpoint', 'Delivery']),
            'due_date' => null,
            'amount' => fake()->randomFloat(2, 100, 1000),
            'status' => MilestoneStatus::Pending,
            'position' => 0,
        ];
    }

    public function forInvoice(Invoice $invoice): static
    {
        return $this->state(fn () => ['invoice_id' => $invoice->id]);
    }
}
