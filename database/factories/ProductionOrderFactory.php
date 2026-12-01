<?php

namespace Database\Factories;

use App\Models\BillOfMaterial;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionOrder>
 */
class ProductionOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bill_of_material_id' => BillOfMaterial::factory(),
            'product_id' => Product::factory(),
            'warehouse_id' => Warehouse::factory(),
            'created_by_id' => null,
            'date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'quantity' => fake()->randomFloat(2, 1, 50),
            'status' => ProductionOrder::STATUS_DRAFT,
            'finished_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
