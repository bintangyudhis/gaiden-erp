<?php

namespace Tests\Feature;

use App\Filament\Widgets\PurchaseStatsWidget;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseCalculator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class PurchaseInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected Contact $supplier;

    protected Product $kabel;

    protected Product $kertas;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-PST', 'name' => 'Kantor Pusat', 'is_active' => true]);
        Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-UTM', 'name' => 'Gudang Utama', 'is_active' => true]);
        $pcs = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        $category = ProductCategory::create(['code' => 'KTG-ELK', 'name' => 'Elektronik', 'is_active' => true]);

        $this->supplier = Contact::create([
            'type' => Contact::TYPE_SUPPLIER,
            'code' => 'PMS-0001',
            'name' => 'PT Sumber Elektronik',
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

    protected function buatPurchaseOrder(string $status = PurchaseOrder::STATUS_SENT): PurchaseOrder
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 20, 'unit_price' => 15000, 'discount' => 0],
            ['qty' => 10, 'unit_price' => 45000, 'discount' => 0],
        ]);

        $order = PurchaseOrder::create([
            'contact_id' => $this->supplier->id,
            'date' => today(),
            'expected_date' => today()->addDays(3),
            'status' => $status,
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

        return $order->fresh();
    }

    /** Alur lengkap sampai invoice: PO disetujui, penerimaan diterima. */
    protected function buatInvoice(): PurchaseInvoice
    {
        $receipt = $this->buatPurchaseOrder()->approve();
        $invoice = $receipt->receive();

        return $invoice->fresh();
    }

    protected function buatRetur(PurchaseInvoice $invoice, string $status = PurchaseReturn::STATUS_DRAFT): PurchaseReturn
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 5, 'unit_price' => 15000, 'discount' => 0],
        ]);

        $return = PurchaseReturn::create([
            'purchase_invoice_id' => $invoice->id,
            'contact_id' => $this->supplier->id,
            'date' => today(),
            'status' => $status,
            ...$totals,
        ]);

        PurchaseReturnItem::create([
            'purchase_return_id' => $return->id, 'product_id' => $this->kabel->id,
            'qty' => 5, 'unit_price' => 15000, 'discount' => 0,
        ]);

        return $return->fresh();
    }

    public function test_penerimaan_diterima_membuat_invoice_pembelian_otomatis(): void
    {
        $receipt = $this->buatPurchaseOrder()->approve();

        $invoice = $receipt->receive();

        $this->assertSame('PIN-'.now()->format('Ym').'-0001', $invoice->number);
        $this->assertSame(PurchaseInvoice::STATUS_DRAFT, $invoice->status);
        $this->assertSame($receipt->id, $invoice->goods_receipt_id);
        $this->assertSame('832500.00', $invoice->total);
        $this->assertCount(2, $invoice->items);
        $this->assertTrue($invoice->isOutstanding());
        $this->assertSame($invoice->id, $receipt->fresh()->purchaseInvoice->id);
    }

    public function test_invoice_pembelian_bisa_ditandai_lunas(): void
    {
        $invoice = $this->buatInvoice();
        $invoice->markAsPaid();

        $this->assertSame(PurchaseInvoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertTrue($invoice->fresh()->isPaid());
        $this->assertFalse($invoice->fresh()->isOutstanding());
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_invoice_pembelian_lunas_tidak_bisa_ditandai_lunas_lagi(): void
    {
        $invoice = $this->buatInvoice();
        $invoice->markAsPaid();

        $this->expectException(LogicException::class);

        $invoice->fresh()->markAsPaid();
    }

    public function test_retur_pembelian_dari_invoice_bisa_disetujui(): void
    {
        $invoice = $this->buatInvoice();
        $return = $this->buatRetur($invoice);

        $this->assertSame('RTB-'.now()->format('Ym').'-0001', $return->number);
        $this->assertSame('83250.00', $return->total);

        $return->approve();

        $this->assertSame(PurchaseReturn::STATUS_APPROVED, $return->fresh()->status);
    }

    public function test_retur_pembelian_dari_invoice_bisa_ditolak(): void
    {
        $invoice = $this->buatInvoice();
        $return = $this->buatRetur($invoice);
        $return->reject();

        $this->assertSame(PurchaseReturn::STATUS_REJECTED, $return->fresh()->status);
    }

    public function test_retur_pembelian_yang_sudah_disetujui_tidak_bisa_disetujui_lagi(): void
    {
        $invoice = $this->buatInvoice();
        $return = $this->buatRetur($invoice);
        $return->approve();

        $this->expectException(LogicException::class);

        $return->fresh()->approve();
    }

    public function test_hitung_ulang_invoice_pembelian_dari_item_tersimpan(): void
    {
        $invoice = $this->buatInvoice();
        $invoice->update(['subtotal' => 0, 'tax' => 0, 'total' => 0]);

        PurchaseCalculator::recalculate($invoice->fresh());

        $this->assertSame('750000.00', $invoice->fresh()->subtotal);
        $this->assertSame('832500.00', $invoice->fresh()->total);
    }

    public function test_halaman_resource_invoice_dan_retur_pembelian_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/admin/purchase-invoices')->assertOk();
        $this->actingAs($admin)->get('/admin/purchase-returns')->assertOk();
    }

    public function test_widget_pembelian_menampilkan_statistik_invoice(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->buatInvoice();

        $this->actingAs($admin);

        Livewire::test(PurchaseStatsWidget::class)
            ->assertSee('Invoice Pembelian Lunas')
            ->assertSee('Hutang Pembelian');
    }
}
