<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Stock;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryOpnameApiTest extends TestCase
{
    use RefreshDatabase;

    protected Product $kabel;

    protected Product $kertas;

    protected Warehouse $utama;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['code' => 'CBG-PST', 'name' => 'Kantor Pusat', 'is_active' => true]);
        $this->utama = Warehouse::create(['branch_id' => $branch->id, 'code' => 'GDG-UTM', 'name' => 'Gudang Utama', 'is_active' => true]);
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

    protected function buatOpname(string $status = StockOpname::STATUS_DRAFT): StockOpname
    {
        $opname = StockOpname::create([
            'warehouse_id' => $this->utama->id,
            'date' => today(),
            'status' => $status,
        ]);

        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'product_id' => $this->kabel->id,
            'system_qty' => 20,
            'counted_qty' => 18,
        ]);

        return $opname;
    }

    public function test_api_opname_dan_peringatan_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/stok/opname')->assertUnauthorized();
        $this->getJson('/api/v1/stok/opname/1')->assertUnauthorized();
        $this->getJson('/api/v1/stok/peringatan')->assertUnauthorized();
    }

    public function test_api_daftar_opname_dengan_token(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->buatOpname(StockOpname::STATUS_DRAFT);
        $this->buatOpname(StockOpname::STATUS_CANCELLED);

        $response = $this->getJson('/api/v1/stok/opname');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));

        $response = $this->getJson('/api/v1/stok/opname?status=draft');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('draft', $response->json('data.0.status'));
    }

    public function test_api_detail_opname_memuat_item(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $opname = $this->buatOpname();

        $response = $this->getJson('/api/v1/stok/opname/'.$opname->id);

        $response->assertOk();
        $this->assertSame($opname->number, $response->json('number'));
        $this->assertCount(1, $response->json('items'));
        $this->assertSame('PRD-0001', $response->json('items.0.product.sku'));
        $this->assertSame('18.00', $response->json('items.0.counted_qty'));
    }

    public function test_api_daftar_peringatan_hanya_stok_menipis(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        StockService::increase($this->kabel, $this->utama, 3);
        StockService::increase($this->kertas, $this->utama, 50);
        Stock::where('product_id', $this->kabel->id)->update(['min_quantity' => 10]);
        Stock::where('product_id', $this->kertas->id)->update(['min_quantity' => 5]);

        $response = $this->getJson('/api/v1/stok/peringatan');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PRD-0001', $response->json('data.0.product.sku'));
        $this->assertSame('3.00', $response->json('data.0.quantity'));
    }

    public function test_api_peringatan_filter_minus(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        StockService::increase($this->kabel, $this->utama, 3);
        Stock::where('product_id', $this->kabel->id)->update(['min_quantity' => 10, 'quantity' => -2]);

        $response = $this->getJson('/api/v1/stok/peringatan?filter=minus');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));

        $response = $this->getJson('/api/v1/stok/peringatan?filter=menipis');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
