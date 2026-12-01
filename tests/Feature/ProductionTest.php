<?php

namespace Tests\Feature;

use App\Filament\Resources\BillOfMaterials\BillOfMaterialResource;
use App\Filament\Resources\ProductionOrders\ProductionOrderResource;
use App\Models\BillOfMaterial;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductionOrder;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    protected Warehouse $gudang;

    protected Product $kabel;

    protected Product $kemasan;

    protected Product $paket;

    protected BillOfMaterial $bom;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-PST', 'name' => 'Kantor Pusat', 'is_active' => true]);
        $this->gudang = Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-UTM', 'name' => 'Gudang Utama', 'is_active' => true]);
        $pcs = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        $kategori = ProductCategory::create(['code' => 'KTG-ELK', 'name' => 'Elektronik', 'is_active' => true]);

        $this->kabel = Product::create([
            'category_id' => $kategori->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0001',
            'name' => 'Kabel USB-C 1 Meter', 'purchase_price' => 15000, 'sale_price' => 25000, 'is_active' => true,
        ]);
        $this->kemasan = Product::create([
            'category_id' => $kategori->id, 'unit_id' => $pcs->id, 'sku' => 'BAHAN-0001',
            'name' => 'Kemasan Paket Kabel', 'purchase_price' => 2000, 'sale_price' => 0, 'is_active' => true,
        ]);
        $this->paket = Product::create([
            'category_id' => $kategori->id, 'unit_id' => $pcs->id, 'sku' => 'PRD-0101',
            'name' => 'Paket Kabel USB-C Isi 5', 'purchase_price' => 77000, 'sale_price' => 110000, 'is_active' => true,
        ]);

        $this->bom = BillOfMaterial::create([
            'product_id' => $this->paket->id,
            'name' => 'BOM Paket Kabel Isi 5',
            'output_quantity' => 1,
            'is_active' => true,
        ]);
        $this->bom->items()->create(['product_id' => $this->kabel->id, 'quantity' => 5]);
        $this->bom->items()->create(['product_id' => $this->kemasan->id, 'quantity' => 1]);
    }

    protected function buatOrder(float $quantity = 10): ProductionOrder
    {
        $order = ProductionOrder::create([
            'bill_of_material_id' => $this->bom->id,
            'product_id' => $this->paket->id,
            'warehouse_id' => $this->gudang->id,
            'date' => today()->toDateString(),
            'quantity' => $quantity,
            'status' => ProductionOrder::STATUS_DRAFT,
        ]);
        $order->syncItemsFromBom();

        return $order;
    }

    public function test_biaya_bahan_bom_dari_harga_beli_komponen(): void
    {
        // 5 kabel x 15.000 + 1 kemasan x 2.000 = 77.000 per paket.
        $this->assertSame(77000.0, $this->bom->materialCost());
        $this->assertSame(77000.0, $this->bom->unitMaterialCost());
    }

    public function test_kebutuhan_bahan_diskalakan_dari_bom(): void
    {
        $order = $this->buatOrder(10);

        $kebutuhan = $order->items()->pluck('quantity', 'product_id');

        $this->assertSame(50.0, (float) $kebutuhan[$this->kabel->id]);
        $this->assertSame(10.0, (float) $kebutuhan[$this->kemasan->id]);
    }

    public function test_selesaikan_produksi_mengeluarkan_bahan_dan_memasukkan_produk_jadi(): void
    {
        StockService::increase($this->kabel, $this->gudang, 100);
        StockService::increase($this->kemasan, $this->gudang, 20);

        $order = $this->buatOrder(10);
        $order->start();
        $order->complete();

        $order->refresh();
        $this->assertSame(ProductionOrder::STATUS_FINISHED, $order->status);
        $this->assertNotNull($order->finished_at);

        $stokKabel = Stock::where('product_id', $this->kabel->id)->where('warehouse_id', $this->gudang->id)->first();
        $stokKemasan = Stock::where('product_id', $this->kemasan->id)->where('warehouse_id', $this->gudang->id)->first();
        $stokPaket = Stock::where('product_id', $this->paket->id)->where('warehouse_id', $this->gudang->id)->first();

        $this->assertSame(50.0, (float) $stokKabel->quantity);
        $this->assertSame(10.0, (float) $stokKemasan->quantity);
        $this->assertSame(10.0, (float) $stokPaket->quantity);

        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_PRODUCTION_OUT)
            ->where('reference_number', $order->number)->where('product_id', $this->kabel->id)->count());
        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_PRODUCTION_IN)
            ->where('reference_number', $order->number)->where('product_id', $this->paket->id)->count());
    }

    public function test_produksi_selesai_tidak_bisa_diselesaikan_atau_dibatalkan_lagi(): void
    {
        $order = $this->buatOrder(2);
        $order->complete();

        $this->expectException(LogicException::class);
        $order->complete();
    }

    public function test_batalkan_hanya_untuk_yang_belum_selesai(): void
    {
        $order = $this->buatOrder(2);
        $order->cancel();

        $this->assertSame(ProductionOrder::STATUS_CANCELLED, $order->status);

        $this->expectException(LogicException::class);
        $order->start();
    }

    public function test_mulai_dari_status_selesai_ditolak(): void
    {
        $order = $this->buatOrder(2);
        $order->start();
        $this->assertSame(ProductionOrder::STATUS_IN_PROGRESS, $order->status);

        $order->complete();

        $this->expectException(LogicException::class);
        $order->start();
    }

    public function test_izin_produksi_mengikuti_peran(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');
        $this->assertTrue($manajer->can('lihat produksi'));
        $this->assertTrue($manajer->can('selesaikan produksi'));
        $this->assertFalse($manajer->can('hapus produksi'));

        $staf = User::factory()->create();
        $staf->assignRole('Staf');
        $this->actingAs($staf);
        $this->assertTrue(BillOfMaterialResource::canViewAny());
        $this->assertTrue(ProductionOrderResource::canViewAny());
        $this->assertFalse(ProductionOrderResource::canCreate());
        $this->assertFalse($staf->can('selesaikan produksi'));
    }

    public function test_perintah_selesai_terkunci_dari_ubah_dan_hapus(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $order = $this->buatOrder(2);
        $this->assertTrue(ProductionOrderResource::canEdit($order));
        $this->assertTrue(ProductionOrderResource::canDelete($order));

        $order->complete();

        $this->assertFalse(ProductionOrderResource::canEdit($order));
        $this->assertFalse(ProductionOrderResource::canDelete($order));
    }
}
