<?php

namespace Tests\Feature;

use App\Filament\Widgets\PurchaseStatsWidget;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseCalculator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class PurchaseTest extends TestCase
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

    public function test_nomor_dokumen_otomatis_berformat_awalan_bulan_urut(): void
    {
        $order = $this->buatPurchaseOrder();

        $this->assertSame('PO-'.now()->format('Ym').'-0001', $order->number);
        $this->assertSame('750000.00', $order->subtotal);
        $this->assertSame('82500.00', $order->tax);
        $this->assertSame('832500.00', $order->total);
    }

    public function test_alur_purchase_order_ke_penerimaan_ke_diterima(): void
    {
        $order = $this->buatPurchaseOrder();

        $receipt = $order->approve();

        $this->assertSame('GRN-'.now()->format('Ym').'-0001', $receipt->number);
        $this->assertSame(GoodsReceipt::STATUS_DRAFT, $receipt->status);
        $this->assertSame($order->id, $receipt->purchase_order_id);
        $this->assertSame('832500.00', $receipt->total);
        $this->assertCount(2, $receipt->items);
        $this->assertSame(PurchaseOrder::STATUS_APPROVED, $order->fresh()->status);

        $receipt->receive();

        $this->assertSame(GoodsReceipt::STATUS_RECEIVED, $receipt->fresh()->status);
        $this->assertTrue($receipt->fresh()->isReceived());
    }

    public function test_purchase_order_yang_sudah_disetujui_tidak_bisa_disetujui_lagi(): void
    {
        $order = $this->buatPurchaseOrder();
        $order->approve();

        $this->expectException(LogicException::class);

        $order->fresh()->approve();
    }

    public function test_purchase_order_yang_sudah_ditolak_tidak_bisa_disetujui(): void
    {
        $order = $this->buatPurchaseOrder(PurchaseOrder::STATUS_DRAFT);
        $order->reject();

        $this->assertSame(PurchaseOrder::STATUS_REJECTED, $order->fresh()->status);

        $this->expectException(LogicException::class);

        $order->fresh()->approve();
    }

    public function test_penerimaan_yang_sudah_diterima_tidak_bisa_diterima_lagi(): void
    {
        $receipt = $this->buatPurchaseOrder()->approve();
        $receipt->receive();

        $this->expectException(LogicException::class);

        $receipt->fresh()->receive();
    }

    public function test_hitung_ulang_dokumen_dari_item_tersimpan(): void
    {
        $order = $this->buatPurchaseOrder();
        $order->update(['subtotal' => 0, 'tax' => 0, 'total' => 0]);

        PurchaseCalculator::recalculate($order->fresh());

        $this->assertSame('750000.00', $order->fresh()->subtotal);
        $this->assertSame('832500.00', $order->fresh()->total);
    }

    public function test_halaman_resource_pembelian_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/admin/purchase-orders')->assertOk();
        $this->actingAs($admin)->get('/admin/goods-receipts')->assertOk();
    }

    public function test_halaman_resource_pembelian_ditolak_untuk_pengguna_tanpa_izin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/purchase-orders')->assertForbidden();
    }

    public function test_widget_pembelian_menampilkan_statistik(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->buatPurchaseOrder();

        $this->actingAs($admin);

        Livewire::test(PurchaseStatsWidget::class)
            ->assertSee('Pembelian')
            ->assertSee('Purchase Order Disetujui')
            ->assertSee('Penerimaan Diterima')
            ->assertSee('PO Menunggu');
    }
}
