<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(), ['*']);

        $category = ProductCategory::create(['code' => 'KTG-001', 'name' => 'Elektronik', 'is_active' => true]);
        $unit = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);

        foreach (range(1, 3) as $nomor) {
            Product::create([
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'sku' => 'PRD-00'.$nomor,
                'name' => 'Produk '.$nomor,
                'purchase_price' => 1000,
                'sale_price' => 2000,
                'is_active' => true,
            ]);
        }
    }

    public function test_per_page_dibatasi_maksimal_seratus(): void
    {
        $response = $this->getJson('/api/v1/produk?per_page=500');

        $response->assertOk();
        $this->assertSame(100, $response->json('per_page'));
    }

    public function test_per_page_kecil_tetap_dihormati(): void
    {
        $response = $this->getJson('/api/v1/produk?per_page=2');

        $response->assertOk();
        $this->assertSame(2, $response->json('per_page'));
        $this->assertCount(2, $response->json('data'));
    }

    public function test_tanpa_per_page_memakai_lima_belas(): void
    {
        $response = $this->getJson('/api/v1/produk');

        $response->assertOk();
        $this->assertSame(15, $response->json('per_page'));
    }
}
