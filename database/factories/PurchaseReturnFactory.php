<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\PurchaseReturn;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseReturn>
 */
class PurchaseReturnFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_invoice_id' => null,
            'contact_id' => Contact::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'status' => PurchaseReturn::STATUS_DRAFT,
            'subtotal' => fake()->randomFloat(2, 10000, 1000000),
            'discount' => 0,
            'tax' => 0,
            'total' => fake()->randomFloat(2, 10000, 1000000),
            'notes' => null,
        ];
    }
}
