<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'code' => fake()->unique()->regexify('GDG-[0-9]{3}'),
            'name' => 'Gudang '.fake()->city(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}
