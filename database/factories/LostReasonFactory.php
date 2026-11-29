<?php

namespace Database\Factories;

use App\Models\LostReason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LostReason>
 */
class LostReasonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
