<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/produk')->assertUnauthorized();
        $this->getJson('/api/v1/kontak')->assertUnauthorized();
    }

    public function test_api_daftar_produk_dengan_token(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $category = ProductCategory::create(['code' => 'KTG-001', 'name' => 'Elektronik', 'is_active' => true]);
        $unit = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'PRD-001',
            'name' => 'Kabel USB-C',
            'purchase_price' => 15000,
            'sale_price' => 25000,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'PRD-002',
            'name' => 'Produk Nonaktif',
            'purchase_price' => 1000,
            'sale_price' => 2000,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/produk');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PRD-001', $response->json('data.0.sku'));
    }

    public function test_api_daftar_kontak_bisa_difilter_jenis(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        Contact::create(['type' => Contact::TYPE_CUSTOMER, 'code' => 'PLG-001', 'name' => 'Toko Sinar Jaya', 'is_active' => true]);
        Contact::create(['type' => Contact::TYPE_SUPPLIER, 'code' => 'PMS-001', 'name' => 'PT Sumber Elektronik', 'is_active' => true]);

        $response = $this->getJson('/api/v1/kontak?type=supplier');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('PMS-001', $response->json('data.0.code'));
    }
}
