<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $pusat = Branch::create([
            'code' => 'CBG-PST',
            'name' => 'Kantor Pusat',
            'phone' => '0281-123456',
            'email' => 'pusat@gaiden.local',
            'address' => 'Jl. Merdeka No. 1, Purwokerto',
            'is_active' => true,
        ]);

        Branch::create([
            'code' => 'CBG-JKT',
            'name' => 'Cabang Jakarta',
            'phone' => '021-7654321',
            'email' => 'jakarta@gaiden.local',
            'address' => 'Jl. Sudirman No. 10, Jakarta',
            'is_active' => true,
        ]);

        Warehouse::create([
            'branch_id' => $pusat->id,
            'code' => 'GDG-UTM',
            'name' => 'Gudang Utama',
            'address' => 'Jl. Merdeka No. 1, Purwokerto',
            'is_active' => true,
        ]);

        $pcs = Unit::create(['code' => 'PCS', 'name' => 'Buah', 'symbol' => 'pcs', 'is_active' => true]);
        $box = Unit::create(['code' => 'BOX', 'name' => 'Kotak', 'symbol' => 'box', 'is_active' => true]);
        Unit::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg', 'is_active' => true]);
        Unit::create(['code' => 'LTR', 'name' => 'Liter', 'symbol' => 'ltr', 'is_active' => true]);

        $elektronik = ProductCategory::create([
            'code' => 'KTG-ELK',
            'name' => 'Elektronik',
            'description' => 'Perangkat elektronik dan aksesorinya.',
            'is_active' => true,
        ]);
        $atk = ProductCategory::create([
            'code' => 'KTG-ATK',
            'name' => 'Alat Tulis Kantor',
            'description' => 'Kebutuhan alat tulis dan kantor.',
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $elektronik->id,
            'unit_id' => $pcs->id,
            'sku' => 'PRD-0001',
            'name' => 'Kabel USB-C 1 Meter',
            'description' => 'Kabel data dan pengisi daya USB-C.',
            'purchase_price' => 15000,
            'sale_price' => 25000,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $atk->id,
            'unit_id' => $box->id,
            'sku' => 'PRD-0002',
            'name' => 'Kertas HVS A4 80 gram',
            'description' => 'Satu rim berisi 500 lembar.',
            'purchase_price' => 45000,
            'sale_price' => 55000,
            'is_active' => true,
        ]);

        Contact::create([
            'type' => Contact::TYPE_CUSTOMER,
            'code' => 'PLG-0001',
            'name' => 'Toko Sinar Jaya',
            'company' => 'Toko Sinar Jaya',
            'email' => 'sinarjaya@example.com',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Pasar No. 5, Purwokerto',
            'is_active' => true,
        ]);
        Contact::create([
            'type' => Contact::TYPE_SUPPLIER,
            'code' => 'PMS-0001',
            'name' => 'PT Sumber Elektronik',
            'company' => 'PT Sumber Elektronik',
            'email' => 'sales@sumberelektronik.example.com',
            'phone' => '021-555-0101',
            'address' => 'Kawasan Industri MM2100, Cikarang',
            'is_active' => true,
        ]);
    }
}
