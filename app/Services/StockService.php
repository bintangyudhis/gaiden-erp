<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * Ambil baris stok produk di gudang, buat bila belum ada.
     * Baris dikunci saat dipakai di dalam transaksi supaya dua
     * proses tidak mengubah stok yang sama bersamaan.
     */
    public static function stockFor(Product $product, Warehouse $warehouse): Stock
    {
        return Stock::lockForUpdate()->firstOrCreate(
            ['product_id' => $product->id, 'warehouse_id' => $warehouse->id],
            ['quantity' => 0, 'min_quantity' => 0],
        );
    }

    /**
     * Tambah stok dan catat mutasi masuk. Dipakai penerimaan barang,
     * retur penjualan, transfer masuk, dan stok opname.
     */
    public static function increase(
        Product $product,
        Warehouse $warehouse,
        float $quantity,
        string $type = StockMovement::TYPE_IN,
        ?string $referenceType = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah stok yang ditambah harus lebih dari nol.');
        }

        return DB::transaction(function () use ($product, $warehouse, $quantity, $type, $referenceType, $referenceNumber, $notes) {
            $stock = self::stockFor($product, $warehouse);
            $before = (float) $stock->quantity;
            $after = round($before + $quantity, 2);

            $stock->update(['quantity' => $after]);

            return self::recordMovement($product, $warehouse, $type, $quantity, $before, $after, $referenceType, $referenceNumber, $notes);
        });
    }

    /**
     * Kurangi stok dan catat mutasi keluar. Dipakai invoice penjualan
     * lunas, retur pembelian, dan transfer keluar.
     *
     * Stok BOLEH minus: barang bisa keluar sebelum stok tercatat
     * (misalnya penjualan lama yang baru diinput). Stok minus ditandai
     * di dasbor supaya segera dikoreksi lewat opname, bukan ditolak
     * diam-diam sehingga penjualan tidak bisa dicatat.
     */
    public static function decrease(
        Product $product,
        Warehouse $warehouse,
        float $quantity,
        string $type = StockMovement::TYPE_OUT,
        ?string $referenceType = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah stok yang dikurangi harus lebih dari nol.');
        }

        return DB::transaction(function () use ($product, $warehouse, $quantity, $type, $referenceType, $referenceNumber, $notes) {
            $stock = self::stockFor($product, $warehouse);
            $before = (float) $stock->quantity;
            $after = round($before - $quantity, 2);

            $stock->update(['quantity' => $after]);

            return self::recordMovement($product, $warehouse, $type, $quantity, $before, $after, $referenceType, $referenceNumber, $notes);
        });
    }

    protected static function recordMovement(
        Product $product,
        Warehouse $warehouse,
        string $type,
        float $quantity,
        float $before,
        float $after,
        ?string $referenceType,
        ?string $referenceNumber,
        ?string $notes,
    ): StockMovement {
        return StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'type' => $type,
            'quantity' => $quantity,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'reference_type' => $referenceType,
            'reference_number' => $referenceNumber,
            'date' => today(),
            'notes' => $notes,
        ]);
    }
}
