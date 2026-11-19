<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Warehouse;
use App\Services\SalesCalculator;
use Illuminate\Database\Seeder;

class SalesSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Contact::where('type', Contact::TYPE_CUSTOMER)->first();
        $branch = Branch::where('code', 'CBG-PST')->first();
        $warehouse = Warehouse::where('code', 'GDG-UTM')->first();
        $kabel = Product::where('sku', 'PRD-0001')->first();
        $kertas = Product::where('sku', 'PRD-0002')->first();

        if (! $customer || ! $kabel || ! $kertas) {
            return;
        }

        $items = [
            ['product' => $kabel, 'qty' => 10, 'unit_price' => 25000, 'discount' => 0],
            ['product' => $kertas, 'qty' => 5, 'unit_price' => 55000, 'discount' => 25000],
        ];

        $totals = SalesCalculator::calculate(array_map(fn ($item) => [
            'qty' => $item['qty'],
            'unit_price' => $item['unit_price'],
            'discount' => $item['discount'],
        ], $items), 0);

        // Penawaran yang masih menunggu: belum diputuskan.
        $quotation = Quotation::create([
            'number' => Quotation::generateNumber(Quotation::DOCUMENT_PREFIX),
            'contact_id' => $customer->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today(),
            'status' => Quotation::STATUS_SENT,
            'notes' => 'Penawaran contoh untuk Toko Sinar Jaya.',
            ...$totals,
        ]);

        foreach ($items as $item) {
            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'product_id' => $item['product']->id,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'],
            ]);
        }

        // Alur lengkap: penawaran disetujui jadi order, order dikonfirmasi jadi invoice lunas.
        $approvedQuotation = Quotation::create([
            'number' => Quotation::generateNumber(Quotation::DOCUMENT_PREFIX),
            'contact_id' => $customer->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today()->subDays(5),
            'status' => Quotation::STATUS_DRAFT,
            'notes' => 'Penawaran contoh yang sudah disetujui.',
            ...$totals,
        ]);

        foreach ($items as $item) {
            QuotationItem::create([
                'quotation_id' => $approvedQuotation->id,
                'product_id' => $item['product']->id,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'],
            ]);
        }

        $order = $approvedQuotation->approve();
        $invoice = $order->confirm();
        $invoice->markAsPaid();

        // Retur sebagian dari invoice yang sudah lunas.
        $returnItems = [
            ['product' => $kabel, 'qty' => 2, 'unit_price' => 25000, 'discount' => 0],
        ];

        $returnTotals = SalesCalculator::calculate(array_map(fn ($item) => [
            'qty' => $item['qty'],
            'unit_price' => $item['unit_price'],
            'discount' => $item['discount'],
        ], $returnItems), 0);

        $retur = SalesReturn::create([
            'number' => SalesReturn::generateNumber(SalesReturn::DOCUMENT_PREFIX),
            'sales_invoice_id' => $invoice->id,
            'contact_id' => $customer->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today(),
            'status' => SalesReturn::STATUS_DRAFT,
            'notes' => 'Retur contoh: 2 kabel rusak.',
            ...$returnTotals,
        ]);

        foreach ($returnItems as $item) {
            SalesReturnItem::create([
                'sales_return_id' => $retur->id,
                'product_id' => $item['product']->id,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'],
            ]);
        }

        // Satu invoice yang belum lunas, sebagai contoh piutang berjalan.
        $openOrder = SalesOrder::create([
            'number' => SalesOrder::generateNumber(SalesOrder::DOCUMENT_PREFIX),
            'contact_id' => $customer->id,
            'branch_id' => $branch?->id,
            'warehouse_id' => $warehouse?->id,
            'date' => today()->subDays(2),
            'status' => SalesOrder::STATUS_DRAFT,
            'notes' => 'Order contoh yang invoicenya belum lunas.',
            ...$totals,
        ]);

        foreach ($items as $item) {
            SalesOrderItem::create([
                'sales_order_id' => $openOrder->id,
                'product_id' => $item['product']->id,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'],
            ]);
        }

        $openInvoice = $openOrder->confirm();
        $openInvoice->update(['status' => SalesInvoice::STATUS_SENT]);
    }
}
