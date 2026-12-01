<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TaxReportService
{
    /**
     * Laporan PPN satu masa pajak. Lapisan laporan saja: angka dibaca
     * dari kolom pajak invoice penjualan dan pembelian yang sudah
     * diterbitkan, dikurangi pajak retur yang sudah disetujui. Tidak
     * ada mesin transaksi pajak baru dan tidak ada integrasi e-Faktur.
     *
     * PPN keluaran adalah pajak yang dipungut dari pelanggan, PPN
     * masukan adalah pajak yang dibayar ke pemasok. Selisih positif
     * berarti kurang bayar, selisih negatif berarti lebih bayar.
     */
    public static function ringkasan(?Carbon $dari = null, ?Carbon $sampai = null): array
    {
        $mulai = ($dari ?? today())->copy()->startOfMonth();
        $akhir = ($sampai ?? today())->copy()->endOfMonth();

        $keluaran = self::dokumenKeluaran($mulai, $akhir);
        $masukan = self::dokumenMasukan($mulai, $akhir);

        $totalKeluaran = round($keluaran->sum('tax'), 2);
        $totalMasukan = round($masukan->sum('tax'), 2);
        $selisih = round($totalKeluaran - $totalMasukan, 2);

        return [
            'dari' => $mulai->toDateString(),
            'sampai' => $akhir->toDateString(),
            'keluaran' => $keluaran->values()->all(),
            'masukan' => $masukan->values()->all(),
            'total_keluaran' => $totalKeluaran,
            'total_masukan' => $totalMasukan,
            'selisih' => $selisih,
            'kurang_bayar' => max(0.0, $selisih),
            'lebih_bayar' => max(0.0, -$selisih),
        ];
    }

    /**
     * Dokumen sumber PPN keluaran: invoice penjualan terkirim dan
     * lunas sebagai penambah, retur penjualan yang disetujui sebagai
     * pengurang dengan pajak bertanda negatif.
     */
    public static function dokumenKeluaran(Carbon $mulai, Carbon $akhir): Collection
    {
        $invoices = SalesInvoice::query()
            ->whereIn('status', [SalesInvoice::STATUS_SENT, SalesInvoice::STATUS_PAID])
            ->whereBetween('date', [$mulai->toDateString(), $akhir->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(fn (SalesInvoice $invoice) => [
                'date' => $invoice->date->toDateString(),
                'number' => $invoice->number,
                'jenis' => 'Invoice Penjualan',
                'tax' => round((float) $invoice->tax, 2),
            ]);

        $returns = SalesReturn::query()
            ->where('status', SalesReturn::STATUS_APPROVED)
            ->whereBetween('date', [$mulai->toDateString(), $akhir->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(fn (SalesReturn $retur) => [
                'date' => $retur->date->toDateString(),
                'number' => $retur->number,
                'jenis' => 'Retur Penjualan',
                'tax' => round(-(float) $retur->tax, 2),
            ]);

        return $invoices->concat($returns)->sortBy('date');
    }

    /**
     * Dokumen sumber PPN masukan: invoice pembelian terkirim dan
     * lunas sebagai penambah, retur pembelian yang disetujui sebagai
     * pengurang dengan pajak bertanda negatif.
     */
    public static function dokumenMasukan(Carbon $mulai, Carbon $akhir): Collection
    {
        $invoices = PurchaseInvoice::query()
            ->whereIn('status', [PurchaseInvoice::STATUS_SENT, PurchaseInvoice::STATUS_PAID])
            ->whereBetween('date', [$mulai->toDateString(), $akhir->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(fn (PurchaseInvoice $invoice) => [
                'date' => $invoice->date->toDateString(),
                'number' => $invoice->number,
                'jenis' => 'Invoice Pembelian',
                'tax' => round((float) $invoice->tax, 2),
            ]);

        $returns = PurchaseReturn::query()
            ->where('status', PurchaseReturn::STATUS_APPROVED)
            ->whereBetween('date', [$mulai->toDateString(), $akhir->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(fn (PurchaseReturn $retur) => [
                'date' => $retur->date->toDateString(),
                'number' => $retur->number,
                'jenis' => 'Retur Pembelian',
                'tax' => round(-(float) $retur->tax, 2),
            ]);

        return $invoices->concat($returns)->sortBy('date');
    }
}
