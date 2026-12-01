<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_cabang_dan_gudang_berelasi(): void
    {
        $branch = Branch::create([
            'code' => 'CBG-001',
            'name' => 'Kantor Pusat',
            'is_active' => true,
        ]);

        $warehouse = Warehouse::create([
            'branch_id' => $branch->id,
            'code' => 'GDG-001',
            'name' => 'Gudang Utama',
            'is_active' => true,
        ]);

        $this->assertTrue($warehouse->branch->is($branch));
        $this->assertCount(1, $branch->fresh()->warehouses);
    }

    public function test_produk_berelasi_ke_kategori_dan_satuan(): void
    {
        $category = ProductCategory::create([
            'code' => 'KTG-001',
            'name' => 'Elektronik',
            'is_active' => true,
        ]);

        $unit = Unit::create([
            'code' => 'PCS',
            'name' => 'Buah',
            'symbol' => 'pcs',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'PRD-001',
            'name' => 'Kabel USB-C',
            'purchase_price' => 15000,
            'sale_price' => 25000,
            'is_active' => true,
        ]);

        $this->assertTrue($product->category->is($category));
        $this->assertTrue($product->unit->is($unit));
        $this->assertSame('25000.00', $product->sale_price);
    }

    public function test_kode_cabang_tidak_boleh_ganda(): void
    {
        Branch::create(['code' => 'CBG-001', 'name' => 'Kantor Pusat', 'is_active' => true]);

        $this->expectException(QueryException::class);

        Branch::create(['code' => 'CBG-001', 'name' => 'Cabang Lain', 'is_active' => true]);
    }

    public function test_kontak_membedakan_pelanggan_dan_pemasok(): void
    {
        $customer = Contact::create([
            'type' => Contact::TYPE_CUSTOMER,
            'code' => 'PLG-001',
            'name' => 'Toko Sinar Jaya',
            'is_active' => true,
        ]);

        $supplier = Contact::create([
            'type' => Contact::TYPE_SUPPLIER,
            'code' => 'PMS-001',
            'name' => 'PT Sumber Elektronik',
            'is_active' => true,
        ]);

        $this->assertTrue($customer->isCustomer());
        $this->assertFalse($customer->isSupplier());
        $this->assertTrue($supplier->isSupplier());
    }

    public function test_seeder_mengisi_data_master(): void
    {
        $this->seed();

        $this->assertSame(2, Branch::count());
        $this->assertSame(2, Warehouse::count());
        $this->assertSame(4, Unit::count());
        $this->assertSame(2, ProductCategory::count());
        // Empat produk: dua dari seeder data master ditambah bahan
        // kemasan dan produk jadi paket kabel dari seeder produksi.
        $this->assertSame(4, Product::count());
        // Tiga kontak: dua dari seeder data master ditambah satu pelanggan
        // hasil konversi lead di seeder CRM.
        $this->assertSame(3, Contact::count());
    }
}
