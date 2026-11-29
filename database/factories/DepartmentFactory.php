<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'code' => fake()->unique()->regexify('DPT-[0-9]{3}'),
            'name' => 'Departemen '.ucfirst(fake()->words(2, true)),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
