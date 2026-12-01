<?php

namespace Database\Factories;

use App\Models\BillOfMaterial;
use App\Models\BillOfMaterialItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillOfMaterialItem>
 */
class BillOfMaterialItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bill_of_material_id' => BillOfMaterial::factory(),
            'product_id' => Product::factory(),
            'quantity' => fake()->randomFloat(2, 1, 20),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
