<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryApiTest extends TestCase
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

    public function test_api_stok_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/stok')->assertUnauthorized();
        $this->getJson('/api/v1/stok/mutasi')->assertUnauthorized();
    }

    public function test_api_daftar_stok_dengan_token(): void
    {
        Sanctum::actingAs(User::factory()->create());

        StockService::increase($this->kabel, $this->utama, 20);
        StockService::increase($this->kertas, $this->utama, 10);

        $response = $this->getJson('/api/v1/stok');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        // Daftar stok diurutkan dari stok paling sedikit, untuk memudahkan pesan ulang.
        $this->assertSame('PRD-0002', $response->json('data.0.product.sku'));
        $this->assertSame('10.00', $response->json('data.0.quantity'));
    }

    public function test_api_daftar_stok_bisa_dicari_nama_produk(): void
    {
        Sanctum::actingAs(User::factory()->create());

        StockService::increase($this->kabel, $this->utama, 20);
        StockService::increase($this->kertas, $this->utama, 10);

        $response = $this->getJson('/api/v1/stok?search=Kabel');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Kabel USB-C 1 Meter', $response->json('data.0.product.name'));
    }

    public function test_api_daftar_stok_bisa_difilter_menipis(): void
    {
        Sanctum::actingAs(User::factory()->create());

        StockService::increase($this->kabel, $this->utama, 20);
        StockService::increase($this->kertas, $this->utama, 10);
        Stock::where('product_id', $this->kertas->id)->update(['min_quantity' => 10]);

        $response = $this->getJson('/api/v1/stok?filter=menipis');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PRD-0002', $response->json('data.0.product.sku'));
    }

    public function test_api_daftar_mutasi_bisa_difilter_jenis(): void
    {
        Sanctum::actingAs(User::factory()->create());

        StockService::increase($this->kabel, $this->utama, 20);
        StockService::decrease($this->kabel, $this->utama, 5);

        $response = $this->getJson('/api/v1/stok/mutasi?type=keluar');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('keluar', $response->json('data.0.type'));
        $this->assertSame('5.00', $response->json('data.0.quantity'));
    }
}
