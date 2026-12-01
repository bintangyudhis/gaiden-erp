<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            RolePermissionSeeder::class,
            MasterDataSeeder::class,
            CompanySettingSeeder::class,
            HrSeeder::class,
            SalesSeeder::class,
            PurchaseSeeder::class,
            InventorySeeder::class,
            AccountingSeeder::class,
            CrmSeeder::class,
            CashBankSeeder::class,
            FixedAssetSeeder::class,
            ProductionSeeder::class,
        ]);
    }
}
