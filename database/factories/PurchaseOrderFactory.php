<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    public function definition(): array
    {
        $date = Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'));

        return [
            'contact_id' => Contact::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'date' => $date->format('Y-m-d'),
            'expected_date' => $date->copy()->addDays(7)->format('Y-m-d'),
            'status' => PurchaseOrder::STATUS_DRAFT,
            'subtotal' => fake()->randomFloat(2, 100000, 5000000),
            'discount' => 0,
            'tax' => 0,
            'total' => fake()->randomFloat(2, 100000, 5000000),
            'notes' => null,
        ];
    }
}
