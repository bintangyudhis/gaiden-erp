<?php

namespace Tests\Feature;

use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Filament\Widgets\InventoryStatsWidget;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class InventoryOpnameTest extends TestCase
{
    use RefreshDatabase;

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

    protected function buatOpname(array $items, ?Warehouse $warehouse = null): StockOpname
    {
        $opname = StockOpname::create([
            'warehouse_id' => ($warehouse ?? $this->utama)->id,
            'date' => today(),
            'status' => StockOpname::STATUS_DRAFT,
        ]);

        foreach ($items as $item) {
            StockOpnameItem::create([
                'stock_opname_id' => $opname->id,
                'product_id' => $item['product']->id,
                'system_qty' => $item['system_qty'],
                'counted_qty' => $item['counted_qty'],
            ]);
        }

        return $opname;
    }

    public function test_opname_selesai_menambah_stok_yang_kurang_dihitung(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 20, 'counted_qty' => 23],
        ]);

        $opname->complete();

        $this->assertSame(StockOpname::STATUS_COMPLETED, $opname->fresh()->status);
        $this->assertSame('23.00', $this->stokProduk($this->kabel));

        $movement = StockMovement::where('type', StockMovement::TYPE_OPNAME)->first();
        $this->assertNotNull($movement);
        $this->assertSame('3.00', (string) $movement->quantity);
        $this->assertSame('20.00', (string) $movement->quantity_before);
        $this->assertSame('23.00', (string) $movement->quantity_after);
        $this->assertSame('StockOpname', $movement->reference_type);
        $this->assertSame($opname->number, $movement->reference_number);
    }

    public function test_opname_selesai_mengurangi_stok_yang_lebih_dihitung(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 20, 'counted_qty' => 17],
        ]);

        $opname->complete();

        $this->assertSame('17.00', $this->stokProduk($this->kabel));

        $movement = StockMovement::where('type', StockMovement::TYPE_OPNAME)->first();
        $this->assertSame('3.00', (string) $movement->quantity);
        $this->assertSame('20.00', (string) $movement->quantity_before);
        $this->assertSame('17.00', (string) $movement->quantity_after);
    }

    public function test_opname_tanpa_selisih_tidak_membuat_mutasi(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 20, 'counted_qty' => 20],
        ]);

        $opname->complete();

        $this->assertSame(StockOpname::STATUS_COMPLETED, $opname->fresh()->status);
        $this->assertSame('20.00', $this->stokProduk($this->kabel));
        $this->assertSame(0, StockMovement::where('type', StockMovement::TYPE_OPNAME)->count());
    }

    public function test_opname_membaca_ulang_stok_sistem_saat_diselesaikan(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 20, 'counted_qty' => 23],
        ]);

        // Stok berubah setelah draf dibuat: penerimaan 5 masuk sebelum opname selesai.
        StockService::increase($this->kabel, $this->utama, 5);

        $opname->complete();

        // Selisih dihitung dari stok terbaru (25), bukan angka draf (20).
        $this->assertSame('23.00', $this->stokProduk($this->kabel));
        $this->assertSame('25.00', (string) $opname->items->first()->fresh()->system_qty);
    }

    public function test_opname_yang_sudah_selesai_tidak_bisa_diselesaikan_lagi(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 20, 'counted_qty' => 21],
        ]);
        $opname->complete();

        $this->expectException(LogicException::class);

        $opname->fresh()->complete();
    }

    public function test_opname_yang_sudah_dibatalkan_tidak_bisa_diselesaikan(): void
    {
        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 0, 'counted_qty' => 5],
        ]);
        $opname->cancel();

        $this->expectException(LogicException::class);

        $opname->fresh()->complete();
    }

    public function test_batalkan_opname_tidak_mengubah_stok(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 20, 'counted_qty' => 15],
        ]);
        $opname->cancel();

        $this->assertSame(StockOpname::STATUS_CANCELLED, $opname->fresh()->status);
        $this->assertSame('20.00', $this->stokProduk($this->kabel));
        $this->assertSame(0, StockMovement::where('type', StockMovement::TYPE_OPNAME)->count());
    }

    public function test_nomor_opname_dibuat_otomatis(): void
    {
        $opname = $this->buatOpname([]);

        $this->assertMatchesRegularExpression('/^OPN-\d{6}-0001$/', $opname->number);
    }

    public function test_selisih_item_dihitung_dari_hasil_hitung(): void
    {
        $opname = $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 120, 'counted_qty' => 118],
            ['product' => $this->kertas, 'system_qty' => 10, 'counted_qty' => 12],
        ]);

        $items = $opname->items()->orderBy('id')->get();

        $this->assertSame(-2.0, $items[0]->difference());
        $this->assertSame(2.0, $items[1]->difference());
    }

    public function test_halaman_opname_dan_peringatan_terbuka_untuk_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/admin/stock-opnames')->assertOk();
        $this->actingAs($admin)->get('/admin/stock-alerts')->assertOk();
    }

    public function test_widget_inventaris_menampilkan_opname_menunggu(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->buatOpname([
            ['product' => $this->kabel, 'system_qty' => 0, 'counted_qty' => 0],
        ]);

        $this->actingAs($admin);

        Livewire::test(InventoryStatsWidget::class)
            ->assertSee('Opname Menunggu');
    }

    public function test_buat_opname_dari_peringatan_membuat_draf(): void
    {
        StockService::increase($this->kabel, $this->utama, 3);
        Stock::where('product_id', $this->kabel->id)->update(['min_quantity' => 10]);

        $stock = Stock::where('product_id', $this->kabel->id)->first();

        $opname = StockAlertResource::buatOpnameDariStok($stock);

        $this->assertSame(StockOpname::STATUS_DRAFT, $opname->status);
        $this->assertSame($this->utama->id, $opname->warehouse_id);
        $this->assertCount(1, $opname->items);
        $this->assertSame('3.00', (string) $opname->items->first()->system_qty);
        $this->assertSame('3.00', (string) $opname->items->first()->counted_qty);
    }
}
