<?php

namespace App\Filament\Widgets;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Warehouse;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MasterDataStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Produk', Product::count())
                ->description('Produk aktif: '.Product::where('is_active', true)->count())
                ->color('primary'),
            Stat::make('Cabang', Branch::count())
                ->description('Gudang: '.Warehouse::count())
                ->color('success'),
            Stat::make('Pelanggan', Contact::where('type', Contact::TYPE_CUSTOMER)->count())
                ->description('Pemasok: '.Contact::where('type', Contact::TYPE_SUPPLIER)->count())
                ->color('info'),
            Stat::make('Kontak', Contact::count())
                ->description('Total pelanggan dan pemasok')
                ->color('warning'),
        ];
    }
}
