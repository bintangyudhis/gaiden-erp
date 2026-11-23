<?php

namespace App\Console\Commands;

use App\Models\Stock;
use Illuminate\Console\Command;

class CekStokMinimum extends Command
{
    protected $signature = 'erp:cek-stok-minimum {--minus : Hanya tampilkan stok yang minus}';

    protected $description = 'Tampilkan produk yang stoknya sudah sampai atau di bawah batas minimum.';

    public function handle(): int
    {
        $query = Stock::with(['product:id,sku,name', 'warehouse:id,name'])
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->orderBy('quantity');

        if ($this->option('minus')) {
            $query->where('quantity', '<', 0);
        }

        $stocks = $query->get();

        if ($stocks->isEmpty()) {
            $this->info('Tidak ada stok yang sampai batas minimum.');

            return self::SUCCESS;
        }

        $this->table(
            ['SKU', 'Produk', 'Gudang', 'Stok', 'Minimum'],
            $stocks->map(fn (Stock $stock): array => [
                $stock->product->sku,
                $stock->product->name,
                $stock->warehouse->name,
                (string) $stock->quantity,
                (string) $stock->min_quantity,
            ])->all(),
        );

        $this->warn($stocks->count().' produk perlu dipesan lagi atau dikoreksi lewat opname.');

        return self::SUCCESS;
    }
}
