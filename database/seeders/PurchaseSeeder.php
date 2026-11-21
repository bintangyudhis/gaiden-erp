<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Warehouse;
use App\Services\PurchaseCalculator;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    public function run(): void
    {
        $supplier = Contact::where('type', Contact::TYPE_SUPPLIER)->first();
        $branch = Branch::where('code', 'CBG-PST')->first();
        $warehouse = Warehouse::where('code', 'GDG-UTM')->first();
        $kabel = Product::where('sku', 'PRD-0001')->first();
        $kertas = Product::where('sku', 'PRD-0002')->first();

        if (! $supplier || ! $kabel || ! $kertas) {
            return;
        }

        $items = [
            ['product' => $kabel, 'qty' => 20, 'unit_price' => 15000, 'discount' => 0],
            ['product' => $kertas, 'qty' => 10, 'unit_price' => 45000, 'discount' => 0],
        ];

        $totals = PurchaseCalculator::calculate(array_map(fn ($item) => [
            'qty' => $item['qty'],
            'unit_price' => $item['unit_price'],
            'discount' => $item['discount'],
        ], $items), 0);

        // Purchase order yang masih menunggu: sudah dikirim ke pemasok.
        $order = PurchaseOrder::create([
            'number' => PurchaseOrder::generateNumber(PurchaseOrder::DOCUMENT_PREFIX),
            'contact_id' => $supplier->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today(),
            'expected_date' => today()->addDays(3),
            'status' => PurchaseOrder::STATUS_SENT,
            'notes' => 'Purchase order contoh untuk PT Sumber Elektronik.',
            ...$totals,
        ]);

        foreach ($items as $item) {
            PurchaseOrderItem::create([
                'purchase_order_id' => $order->id,
                'product_id' => $item['product']->id,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'],
            ]);
        }

        // Alur lengkap: purchase order disetujui jadi penerimaan, barang diterima.
        $approvedOrder = PurchaseOrder::create([
            'number' => PurchaseOrder::generateNumber(PurchaseOrder::DOCUMENT_PREFIX),
            'contact_id' => $supplier->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today()->subDays(5),
            'expected_date' => today()->subDays(2),
            'status' => PurchaseOrder::STATUS_DRAFT,
            'notes' => 'Purchase order contoh yang sudah disetujui.',
            ...$totals,
        ]);

        foreach ($items as $item) {
            PurchaseOrderItem::create([
                'purchase_order_id' => $approvedOrder->id,
                'product_id' => $item['product']->id,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'],
            ]);
        }

        $receipt = $approvedOrder->approve();
        $invoice = $receipt->receive();

        // Invoice dari penerimaan langsung lunas: hutang ke pemasok terbayar.
        $invoice->markAsPaid();

        // Sebagian kabel rusak, dikembalikan ke pemasok dan retur disetujui.
        $returnTotals = PurchaseCalculator::calculate([
            ['qty' => 5, 'unit_price' => 15000, 'discount' => 0],
        ]);

        $return = PurchaseReturn::create([
            'number' => PurchaseReturn::generateNumber(PurchaseReturn::DOCUMENT_PREFIX),
            'purchase_invoice_id' => $invoice->id,
            'contact_id' => $supplier->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today(),
            'status' => PurchaseReturn::STATUS_DRAFT,
            'notes' => 'Retur contoh: 5 kabel rusak dikembalikan ke PT Sumber Elektronik.',
            ...$returnTotals,
        ]);

        PurchaseReturnItem::create([
            'purchase_return_id' => $return->id,
            'product_id' => $kabel->id,
            'qty' => 5,
            'unit_price' => 15000,
            'discount' => 0,
        ]);

        $return->approve();
    }
}
