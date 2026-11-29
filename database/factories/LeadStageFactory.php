<?php

namespace Database\Factories;

use App\Models\LeadStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadStage>
 */
class LeadStageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'color' => fake()->randomElement(['gray', 'info', 'warning', 'primary', 'success', 'danger']),
            'sort_order' => fake()->numberBetween(1, 10),
            'is_won' => false,
            'is_lost' => false,
            'is_default' => false,
        ];
    }
}
