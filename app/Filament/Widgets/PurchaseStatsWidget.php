<?php

namespace App\Filament\Widgets;

use App\Models\GoodsReceipt;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PurchaseStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $month = now()->format('Y-m');

        return [
            Stat::make('Pembelian '.$month, 'Rp '.number_format((float) PurchaseOrder::where('status', PurchaseOrder::STATUS_APPROVED)->whereYear('date', now()->year)->whereMonth('date', now()->month)->sum('total'), 0, ',', '.'))
                ->description('Total purchase order disetujui bulan ini')
                ->color('success'),
            Stat::make('Purchase Order Disetujui', PurchaseOrder::where('status', PurchaseOrder::STATUS_APPROVED)->count())
                ->description('Jumlah purchase order yang disetujui')
                ->color('primary'),
            Stat::make('Penerimaan Diterima', GoodsReceipt::where('status', GoodsReceipt::STATUS_RECEIVED)->count())
                ->description('Jumlah penerimaan barang yang sudah diterima')
                ->color('info'),
            Stat::make('PO Menunggu', PurchaseOrder::whereIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_SENT])->count())
                ->description('Purchase order yang belum diputuskan')
                ->color('warning'),
            Stat::make('Invoice Pembelian Lunas', PurchaseInvoice::where('status', PurchaseInvoice::STATUS_PAID)->count())
                ->description('Jumlah invoice pembelian yang sudah lunas')
                ->color('success'),
            Stat::make('Hutang Pembelian', 'Rp '.number_format((float) PurchaseInvoice::whereNotIn('status', [PurchaseInvoice::STATUS_PAID, PurchaseInvoice::STATUS_CANCELLED])->sum('total'), 0, ',', '.'))
                ->description('Total invoice pembelian yang belum lunas')
                ->color('warning'),
        ];
    }
}
