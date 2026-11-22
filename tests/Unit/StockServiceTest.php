<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Product $kabel;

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
    }

    public function test_tambah_stok_membuat_baris_stok_dan_mutasi(): void
    {
        $movement = StockService::increase($this->kabel, $this->utama, 20, StockMovement::TYPE_IN, 'GoodsReceipt', 'GRN-202611-0001');

        $this->assertSame('20.00', Stock::first()->quantity);
        $this->assertSame(StockMovement::TYPE_IN, $movement->type);
        $this->assertSame('0.00', $movement->quantity_before);
        $this->assertSame('20.00', $movement->quantity_after);
        $this->assertSame('GRN-202611-0001', $movement->reference_number);
    }

    public function test_kurangi_stok_mencatat_stok_sebelum_dan_sesudah(): void
    {
        StockService::increase($this->kabel, $this->utama, 20);

        $movement = StockService::decrease($this->kabel, $this->utama, 8, StockMovement::TYPE_OUT, 'SalesInvoice', 'INV-202611-0001');

        $this->assertSame('12.00', Stock::first()->quantity);
        $this->assertSame('20.00', $movement->quantity_before);
        $this->assertSame('12.00', $movement->quantity_after);
    }

    public function test_kurangi_stok_boleh_minus_dan_tercatat(): void
    {
        $movement = StockService::decrease($this->kabel, $this->utama, 5);

        $this->assertSame('-5.00', Stock::first()->quantity);
        $this->assertTrue(Stock::first()->isNegative());
        $this->assertSame('-5.00', $movement->quantity_after);
    }

    public function test_jumlah_nol_atau_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        StockService::increase($this->kabel, $this->utama, 0);
    }

    public function test_stok_ditandai_menipis_bila_sampai_batas_minimum(): void
    {
        StockService::increase($this->kabel, $this->utama, 5);

        $stock = Stock::first();
        $stock->update(['min_quantity' => 5]);

        $this->assertTrue($stock->fresh()->isLow());
    }
}
