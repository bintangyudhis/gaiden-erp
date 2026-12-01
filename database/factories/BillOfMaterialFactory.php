<?php

namespace Database\Factories;

use App\Models\BillOfMaterial;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillOfMaterial>
 */
class BillOfMaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'BOM '.ucfirst(fake()->words(2, true)),
            'output_quantity' => fake()->randomFloat(2, 1, 10),
            'is_active' => true,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
