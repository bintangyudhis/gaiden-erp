<?php

namespace Database\Seeders;

use App\Models\BillOfMaterial;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductionOrder;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Contoh produksi: satu produk jadi Paket Kabel USB-C Isi 5
     * dengan BOM berisi kabel satuan dan bahan kemasan, plus satu
     * perintah produksi draft di Gudang Utama. Produk contoh dibuat
     * di sini karena master data bawaan hanya berisi produk dagang.
     */
    public function run(): void
    {
        $kategori = ProductCategory::where('code', 'KTG-ELK')->first();
        $pcs = Unit::where('code', 'PCS')->first();
        $utama = Warehouse::where('code', 'GDG-UTM')->first();
        $kabel = Product::where('sku', 'PRD-0001')->first();

        if (! $kategori || ! $pcs || ! $utama || ! $kabel) {
            return;
        }

        $kemasan = Product::firstOrCreate(
            ['sku' => 'BAHAN-0001'],
            [
                'category_id' => $kategori->id,
                'unit_id' => $pcs->id,
                'name' => 'Kemasan Paket Kabel',
                'description' => 'Kotak kemasan untuk paket kabel isi 5.',
                'purchase_price' => 2000,
                'sale_price' => 0,
                'is_active' => true,
            ],
        );

        $paket = Product::firstOrCreate(
            ['sku' => 'PRD-0101'],
            [
                'category_id' => $kategori->id,
                'unit_id' => $pcs->id,
                'name' => 'Paket Kabel USB-C Isi 5',
                'description' => 'Paket hemat lima kabel USB-C 1 meter.',
                'purchase_price' => 77000,
                'sale_price' => 110000,
                'is_active' => true,
            ],
        );

        $bom = BillOfMaterial::firstOrCreate(
            ['product_id' => $paket->id],
            [
                'name' => 'BOM Paket Kabel USB-C Isi 5',
                'output_quantity' => 1,
                'is_active' => true,
            ],
        );

        $bom->items()->firstOrCreate(
            ['product_id' => $kabel->id],
            ['quantity' => 5],
        );
        $bom->items()->firstOrCreate(
            ['product_id' => $kemasan->id],
            ['quantity' => 1],
        );

        $order = ProductionOrder::firstOrCreate(
            ['number' => 'PRD-CONTOH-001'],
            [
                'bill_of_material_id' => $bom->id,
                'product_id' => $paket->id,
                'warehouse_id' => $utama->id,
                'date' => today()->toDateString(),
                'quantity' => 10,
                'status' => ProductionOrder::STATUS_DRAFT,
            ],
        );

        if ($order->items()->count() === 0) {
            $order->syncItemsFromBom();
        }
    }
}
