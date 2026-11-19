<?php

namespace App\Filament\Widgets;

use App\Models\Quotation;
use App\Models\SalesInvoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $month = now()->format('Y-m');

        return [
            Stat::make('Penjualan '.$month, 'Rp '.number_format((float) SalesInvoice::where('status', SalesInvoice::STATUS_PAID)->whereYear('date', now()->year)->whereMonth('date', now()->month)->sum('total'), 0, ',', '.'))
                ->description('Total invoice lunas bulan ini')
                ->color('success'),
            Stat::make('Invoice Lunas', SalesInvoice::where('status', SalesInvoice::STATUS_PAID)->count())
                ->description('Jumlah invoice yang sudah lunas')
                ->color('primary'),
            Stat::make('Piutang Berjalan', 'Rp '.number_format((float) SalesInvoice::whereNotIn('status', [SalesInvoice::STATUS_PAID, SalesInvoice::STATUS_CANCELLED])->sum('total'), 0, ',', '.'))
                ->description('Total invoice yang belum lunas')
                ->color('warning'),
            Stat::make('Penawaran Menunggu', Quotation::where('status', Quotation::STATUS_SENT)->count())
                ->description('Penawaran terkirim belum diputuskan')
                ->color('info'),
        ];
    }
}
