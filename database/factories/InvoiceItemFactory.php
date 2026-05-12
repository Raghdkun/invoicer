<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $word = fake()->word();

        return [
            'name_en' => ucfirst($word),
            'name_ar' => 'بند '.$word,
            'description_en' => null,
            'description_ar' => null,
            'price' => fake()->randomFloat(2, 50, 1000),
            'quantity' => 1,
            'position' => 0,
        ];
    }

    public function forInvoice(Invoice $invoice): static
    {
        return $this->state(fn () => ['invoice_id' => $invoice->id]);
    }
}
