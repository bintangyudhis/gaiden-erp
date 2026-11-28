<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TableEagerLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_produk_memuat_relasi_tanpa_n_plus_satu(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $category = ProductCategory::create(['code' => 'KTG-001', 'name' => 'Elektronik', 'is_active' => true]);
        $unit = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);

        foreach (range(1, 10) as $nomor) {
            Product::create([
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'sku' => 'PRD-'.str_pad((string) $nomor, 3, '0', STR_PAD_LEFT),
                'name' => 'Produk '.$nomor,
                'purchase_price' => 1000,
                'sale_price' => 2000,
                'is_active' => true,
            ]);
        }

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($admin)->get('/admin/products')->assertOk();

        $queries = DB::getQueryLog();
        $kategoriQueries = array_filter($queries, fn ($q) => str_contains($q['query'], 'product_categories'));
        $unitQueries = array_filter($queries, fn ($q) => str_contains($q['query'], 'units'));

        $this->assertLessThanOrEqual(2, count($kategoriQueries));
        $this->assertLessThanOrEqual(2, count($unitQueries));
    }
}
