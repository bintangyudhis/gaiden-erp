<?php

namespace App\Filament\Widgets;

use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class InventoryStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $nilaiStok = (float) Stock::join('products', 'stocks.product_id', '=', 'products.id')
            ->sum(DB::raw('stocks.quantity * products.purchase_price'));

        return [
            Stat::make('Produk Berstok', Stock::count())
                ->description('Jenis produk yang tercatat stoknya')
                ->color('primary'),
            Stat::make('Nilai Stok', 'Rp '.number_format($nilaiStok, 0, ',', '.'))
                ->description('Total nilai stok dihitung dari harga beli')
                ->color('primary'),
            Stat::make('Stok Menipis', Stock::whereColumn('quantity', '<=', 'min_quantity')->count())
                ->description('Produk yang stoknya sampai batas minimum')
                ->color('warning'),
            Stat::make('Stok Minus', Stock::where('quantity', '<', 0)->count())
                ->description('Produk yang stoknya minus, perlu dikoreksi')
                ->color('danger'),
            Stat::make('Transfer Menunggu', StockTransfer::where('status', StockTransfer::STATUS_DRAFT)->count())
                ->description('Transfer stok yang masih draft')
                ->color('info'),
            Stat::make('Opname Menunggu', StockOpname::where('status', StockOpname::STATUS_DRAFT)->count())
                ->description('Opname stok yang masih draft')
                ->color('info'),
            Stat::make('Mutasi Hari Ini', StockMovement::whereDate('date', today())->count())
                ->description('Jumlah mutasi stok hari ini')
                ->color('success'),
        ];
    }
}
