<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\LeadStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company' => fake()->optional()->company(),
            'email' => fake()->optional()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'source' => fake()->randomElement(Lead::SOURCES),
            'estimated_value' => fake()->randomFloat(2, 0, 100000000),
            'probability' => fake()->numberBetween(0, 100),
            'expected_close_date' => fake()->optional()->dateTimeBetween('now', '+90 days')->format('Y-m-d'),
            'lead_stage_id' => LeadStage::factory(),
            'assigned_to_id' => null,
            'contact_id' => null,
            'lost_reason_id' => null,
            'notes' => null,
        ];
    }
}
