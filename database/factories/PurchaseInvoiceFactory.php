<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\PurchaseInvoice;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseInvoice>
 */
class PurchaseInvoiceFactory extends Factory
{
    public function definition(): array
    {
        $date = Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'));

        return [
            'goods_receipt_id' => null,
            'purchase_order_id' => null,
            'contact_id' => Contact::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'date' => $date->format('Y-m-d'),
            'due_date' => $date->copy()->addDays(30)->format('Y-m-d'),
            'status' => PurchaseInvoice::STATUS_DRAFT,
            'subtotal' => fake()->randomFloat(2, 100000, 5000000),
            'discount' => 0,
            'tax' => 0,
            'total' => fake()->randomFloat(2, 100000, 5000000),
            'paid_at' => null,
            'notes' => null,
        ];
    }
}
