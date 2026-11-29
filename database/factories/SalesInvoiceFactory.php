<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesInvoice>
 */
class SalesInvoiceFactory extends Factory
{
    public function definition(): array
    {
        $date = Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'));

        return [
            'sales_order_id' => null,
            'contact_id' => Contact::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'date' => $date->format('Y-m-d'),
            'due_date' => $date->copy()->addDays(14)->format('Y-m-d'),
            'status' => SalesInvoice::STATUS_DRAFT,
            'subtotal' => fake()->randomFloat(2, 100000, 5000000),
            'discount' => 0,
            'tax' => 0,
            'total' => fake()->randomFloat(2, 100000, 5000000),
            'paid_at' => null,
            'notes' => null,
        ];
    }
}
