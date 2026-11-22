<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $utama = Warehouse::where('code', 'GDG-UTM')->first();
        $pusat = Branch::where('code', 'CBG-PST')->first();

        if (! $utama || ! $pusat) {
            return;
        }

        $cadangan = Warehouse::firstOrCreate(
            ['code' => 'GDG-CDG'],
            [
                'branch_id' => $pusat->id,
                'name' => 'Gudang Cadangan',
                'address' => 'Jl. Merdeka No. 1, Purwokerto',
                'is_active' => true,
            ],
        );

        $contoh = [
            ['sku' => 'PRD-0001', 'qty' => 120, 'min' => 10],
            ['sku' => 'PRD-0002', 'qty' => 45, 'min' => 5],
        ];

        foreach ($contoh as $item) {
            $product = Product::where('sku', $item['sku'])->first();

            if (! $product) {
                continue;
            }

            $stock = Stock::firstOrCreate(
                ['product_id' => $product->id, 'warehouse_id' => $utama->id],
                ['quantity' => 0, 'min_quantity' => $item['min']],
            );
            $stock->update(['min_quantity' => $item['min']]);

            if (! $stock->wasRecentlyCreated) {
                continue;
            }

            StockService::increase(
                $product,
                $utama,
                (float) $item['qty'],
                StockMovement::TYPE_IN,
                'Stok Awal',
                null,
                'Stok awal contoh dari seeder.',
            );
        }

        $kabel = Product::where('sku', 'PRD-0001')->first();

        if ($kabel && StockTransfer::count() === 0) {
            $transfer = StockTransfer::create([
                'number' => StockTransfer::generateNumber(StockTransfer::DOCUMENT_PREFIX),
                'from_warehouse_id' => $utama->id,
                'to_warehouse_id' => $cadangan->id,
                'branch_id' => $pusat->id,
                'date' => today(),
                'status' => StockTransfer::STATUS_DRAFT,
                'notes' => 'Contoh transfer draft, selesaikan dari menu Transfer Stok.',
            ]);

            StockTransferItem::create([
                'stock_transfer_id' => $transfer->id,
                'product_id' => $kabel->id,
                'qty' => 10,
            ]);
        }
    }
}
