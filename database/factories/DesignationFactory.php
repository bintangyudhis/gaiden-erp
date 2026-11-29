<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Designation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Designation>
 */
class DesignationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'code' => fake()->unique()->regexify('JBT-[0-9]{3}'),
            'name' => fake()->jobTitle(),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
