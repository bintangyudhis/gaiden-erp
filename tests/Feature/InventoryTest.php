<?php

namespace Tests\Feature;

use App\Filament\Widgets\InventoryStatsWidget;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseCalculator;
use App\Services\SalesCalculator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected Contact $supplier;

    protected Contact $customer;

    protected Product $kabel;

    protected Product $kertas;

    protected Warehouse $utama;

    protected Warehouse $cadangan;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-PST', 'name' => 'Kantor Pusat', 'is_active' => true]);
        $this->utama = Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-UTM', 'name' => 'Gudang Utama', 'is_active' => true]);
        $this->cadangan = Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-CDG', 'name' => 'Gudang Cadangan', 'is_active' => true]);
        $pcs = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        $category = ProductCategory::create(['code' => 'KTG-ELK', 'name' => 'Elektronik', 'is_active' => true]);

        $this->supplier = Contact::create([
            'type' => Contact::TYPE_SUPPLIER,
            'code' => 'PMS-0001',
            'name' => 'PT Sumber Elektronik',
            'is_active' => true,
        ]);
        $this->customer = Contact::create([
            'type' => Contact::TYPE_CUSTOMER,
            'code' => 'PLG-0001',
            'name' => 'Toko Sinar Jaya',
            'is_active' => true,
        ]);
        $this->kabel = Product::create([
            'category_id' => $category->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0001',
            'name' => 'Kabel USB-C 1 Meter', 'purchase_price' => 15000, 'sale_price' => 25000, 'is_active' => true,
        ]);
        $this->kertas = Product::create([
            'category_id' => $category->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0002',
            'name' => 'Kertas HVS A4', 'purchase_price' => 45000, 'sale_price' => 55000, 'is_active' => true,
        ]);
    }

    protected function stokProduk(Product $product, ?Warehouse $warehouse = null): string
    {
        $warehouse ??= $this->utama;

        return (string) (Stock::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)->first()?->quantity ?? '0.00');
    }

    protected function buatInvoicePembelian(): PurchaseInvoice
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 20, 'unit_price' => 15000, 'discount' => 0],
            ['qty' => 10, 'unit_price' => 45000, 'discount' => 0],
        ]);

        $order = PurchaseOrder::create([
            'contact_id' => $this->supplier->id,
            'warehouse_id' => $this->utama->id,
            'date' => today(),
            'expected_date' => today()->addDays(3),
            'status' => PurchaseOrder::STATUS_SENT,
            ...$totals,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $order->id, 'product_id' => $this->kabel->id,
            'qty' => 20, 'unit_price' => 15000, 'discount' => 0,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $order->id, 'product_id' => $this->kertas->id,
            'qty' => 10, 'unit_price' => 45000, 'discount' => 0,
        ]);

        $receipt = $order->fresh()->approve();

        return $receipt->receive()->fresh();
    }

    protected function buatInvoicePenjualanLunas(): SalesInvoice
    {
        $totals = SalesCalculator::calculate([
            ['qty' => 10, 'unit_price' => 25000, 'discount' => 0],
            ['qty' => 5, 'unit_price' => 55000, 'discount' => 25000],
        ]);

        $quotation = Quotation::create([
            'contact_id' => $this->customer->id,
            'warehouse_id' => $this->utama->id,
            'date' => today(),
            'status' => Quotation::STATUS_SENT,
            ...$totals,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id, 'product_id' => $this->kabel->id,
            'qty' => 10, 'unit_price' => 25000, 'discount' => 0,
        ]);
        QuotationItem::create([
            'quotation_id' => $quotation->id, 'product_id' => $this->kertas->id,
            'qty' => 5, 'unit_price' => 55000, 'discount' => 25000,
        ]);

        $invoice = $quotation->fresh()->approve()->confirm();
        $invoice->markAsPaid();

        return $invoice->fresh();
    }

    public function test_penerimaan_diterima_menambah_stok(): void
    {
        $this->buatInvoicePembelian();

        $this->assertSame('20.00', $this->stokProduk($this->kabel));
        $this->assertSame('10.00', $this->stokProduk($this->kertas));
        $this->assertSame(2, StockMovement::where('type', StockMovement::TYPE_IN)->count());
    }

    public function test_invoice_penjualan_lunas_mengurangi_stok(): void
    {
        $this->buatInvoicePembelian();
        $this->buatInvoicePenjualanLunas();

        $this->assertSame('10.00', $this->stokProduk($this->kabel));
        $this->assertSame('5.00', $this->stokProduk($this->kertas));
        $this->assertSame(2, StockMovement::where('type', StockMovement::TYPE_OUT)->count());
    }

    public function test_retur_penjualan_disetujui_mengembalikan_stok(): void
    {
        $this->buatInvoicePembelian();
        $invoice = $this->buatInvoicePenjualanLunas();

        $totals = SalesCalculator::calculate([
            ['qty' => 4, 'unit_price' => 25000, 'discount' => 0],
        ]);

        $return = SalesReturn::create([
            'sales_invoice_id' => $invoice->id,
            'contact_id' => $this->customer->id,
            'warehouse_id' => $this->utama->id,
            'date' => today(),
            'status' => SalesReturn::STATUS_DRAFT,
            ...$totals,
        ]);
        SalesReturnItem::create([
            'sales_return_id' => $return->id, 'product_id' => $this->kabel->id,
            'qty' => 4, 'unit_price' => 25000, 'discount' => 0,
        ]);

        $return->approve();

        $this->assertSame('14.00', $this->stokProduk($this->kabel));
    }

    public function test_retur_pembelian_disetujui_mengurangi_stok(): void
    {
        $invoice = $this->buatInvoicePembelian();

        $totals = PurchaseCalculator::calculate([
            ['qty' => 5, 'unit_price' => 15000, 'discount' => 0],
        ]);

        $return = PurchaseReturn::create([
            'purchase_invoice_id' => $invoice->id,
            'contact_id' => $this->supplier->id,
            'warehouse_id' => $this->utama->id,
            'date' => today(),
            'status' => PurchaseReturn::STATUS_DRAFT,
            ...$totals,
        ]);
        PurchaseReturnItem::create([
            'purchase_return_id' => $return->id, 'product_id' => $this->kabel->id,
            'qty' => 5, 'unit_price' => 15000, 'discount' => 0,
        ]);

        $return->approve();

        $this->assertSame('15.00', $this->stokProduk($this->kabel));
    }

    public function test_transfer_selesai_memindahkan_stok_antar_gudang(): void
    {
        $this->buatInvoicePembelian();

        $transfer = StockTransfer::create([
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cadangan->id,
            'date' => today(),
            'status' => StockTransfer::STATUS_DRAFT,
        ]);
        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id, 'product_id' => $this->kabel->id, 'qty' => 8,
        ]);

        $transfer->complete();

        $this->assertSame(StockTransfer::STATUS_COMPLETED, $transfer->fresh()->status);
        $this->assertSame('12.00', $this->stokProduk($this->kabel, $this->utama));
        $this->assertSame('8.00', $this->stokProduk($this->kabel, $this->cadangan));
        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_TRANSFER_OUT)->count());
        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_TRANSFER_IN)->count());
    }

    public function test_transfer_gudang_yang_sama_ditolak(): void
    {
        $transfer = StockTransfer::create([
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->utama->id,
            'date' => today(),
            'status' => StockTransfer::STATUS_DRAFT,
        ]);
        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id, 'product_id' => $this->kabel->id, 'qty' => 2,
        ]);

        $this->expectException(LogicException::class);

        $transfer->complete();
    }

    public function test_transfer_yang_sudah_selesai_tidak_bisa_diselesaikan_lagi(): void
    {
        $this->buatInvoicePembelian();

        $transfer = StockTransfer::create([
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cadangan->id,
            'date' => today(),
            'status' => StockTransfer::STATUS_DRAFT,
        ]);
        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id, 'product_id' => $this->kabel->id, 'qty' => 2,
        ]);

        $transfer->complete();

        $this->expectException(LogicException::class);

        $transfer->fresh()->complete();
    }

    public function test_halaman_resource_inventaris_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/admin/stocks')->assertOk();
        $this->actingAs($admin)->get('/admin/stock-movements')->assertOk();
        $this->actingAs($admin)->get('/admin/stock-transfers')->assertOk();
    }

    public function test_widget_inventaris_menampilkan_statistik_stok(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->buatInvoicePembelian();

        $this->actingAs($admin);

        Livewire::test(InventoryStatsWidget::class)
            ->assertSee('Produk Berstok')
            ->assertSee('Nilai Stok')
            ->assertSee('Stok Menipis')
            ->assertSee('Stok Minus');
    }
}
