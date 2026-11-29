<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesInvoiceItem>
 */
class SalesInvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->randomFloat(2, 1, 10);
        $unitPrice = fake()->randomFloat(2, 1000, 100000);

        return [
            'sales_invoice_id' => SalesInvoice::factory(),
            'product_id' => Product::factory(),
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'discount' => 0,
            'subtotal' => $qty * $unitPrice,
        ];
    }
}
