<?php

namespace Database\Factories;

use App\Enums\FeatureStatus;
use App\Models\Category;
use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $word = fake()->word();

        return [
            'name_en' => ucfirst($word),
            'name_ar' => 'ميزة '.$word,
            'description_en' => fake()->optional()->sentence(),
            'description_ar' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 50, 5000),
            'status' => FeatureStatus::Proposed,
            'hours' => fake()->optional()->numberBetween(1, 80),
            'position' => 0,
        ];
    }

    public function forCategory(Category $category): static
    {
        return $this->state(fn () => [
            'category_id' => $category->id,
            'team_id' => $category->team_id,
        ]);
    }
}
