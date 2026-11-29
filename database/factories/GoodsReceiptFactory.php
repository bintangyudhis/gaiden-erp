<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\GoodsReceipt;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceipt>
 */
class GoodsReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_order_id' => null,
            'contact_id' => Contact::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'status' => GoodsReceipt::STATUS_DRAFT,
            'subtotal' => fake()->randomFloat(2, 100000, 5000000),
            'discount' => 0,
            'tax' => 0,
            'total' => fake()->randomFloat(2, 100000, 5000000),
            'notes' => null,
        ];
    }
}
