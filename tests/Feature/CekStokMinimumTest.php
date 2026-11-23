<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CekStokMinimumTest extends TestCase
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

    public function test_perintah_menampilkan_stok_yang_menipis(): void
    {
        StockService::increase($this->kabel, $this->utama, 3);
        StockService::increase($this->kertas, $this->utama, 50);
        Stock::where('product_id', $this->kabel->id)->update(['min_quantity' => 10]);
        Stock::where('product_id', $this->kertas->id)->update(['min_quantity' => 5]);

        $exitCode = Artisan::call('erp:cek-stok-minimum');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('PRD-0001', Artisan::output());
        $this->assertStringNotContainsString('PRD-0002', Artisan::output());
    }

    public function test_perintah_minus_hanya_menampilkan_stok_minus(): void
    {
        StockService::increase($this->kabel, $this->utama, 3);
        Stock::where('product_id', $this->kabel->id)->update(['min_quantity' => 10, 'quantity' => -2]);
        StockService::increase($this->kertas, $this->utama, 4);
        Stock::where('product_id', $this->kertas->id)->update(['min_quantity' => 10]);

        $exitCode = Artisan::call('erp:cek-stok-minimum', ['--minus' => true]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('PRD-0001', Artisan::output());
        $this->assertStringNotContainsString('PRD-0002', Artisan::output());
    }

    public function test_perintah_melapor_bila_tidak_ada_stok_menipis(): void
    {
        StockService::increase($this->kabel, $this->utama, 50);

        $exitCode = Artisan::call('erp:cek-stok-minimum');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Tidak ada stok yang sampai batas minimum.', Artisan::output());
    }
}
