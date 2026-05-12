<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount' => fake()->randomFloat(2, 50, 1000),
            'paid_at' => now(),
            'method' => fake()->randomElement(['cash', 'wire', 'card', null]),
            'reference' => fake()->optional()->bothify('REF-#####'),
            'notes' => null,
        ];
    }

    public function forInvoice(Invoice $invoice): static
    {
        return $this->state(fn () => [
            'invoice_id' => $invoice->id,
            'team_id' => $invoice->team_id,
        ]);
    }
}
