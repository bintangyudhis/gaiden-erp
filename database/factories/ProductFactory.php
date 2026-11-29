<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => ProductCategory::factory(),
            'unit_id' => Unit::factory(),
            'sku' => fake()->unique()->regexify('SKU-[0-9]{6}'),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->optional()->sentence(),
            'purchase_price' => fake()->randomFloat(2, 1000, 100000),
            'sale_price' => fake()->randomFloat(2, 1000, 200000),
            'is_active' => true,
        ];
    }
}
