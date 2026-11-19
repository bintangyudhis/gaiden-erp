<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class SalesCalculator
{
    /** Tarif PPN yang dipakai modul Penjualan, 11 persen. */
    public const TAX_RATE = 0.11;

    /**
     * Hitung subtotal satu baris item: qty x harga satuan - diskon baris.
     * Hasil tidak pernah negatif.
     */
    public static function itemSubtotal(float $qty, float $unitPrice, float $discount = 0): float
    {
        if ($qty < 0 || $unitPrice < 0 || $discount < 0) {
            throw new InvalidArgumentException('Qty, harga satuan, dan diskon tidak boleh negatif.');
        }

        return max(0.0, round($qty * $unitPrice - $discount, 2));
    }

    /**
     * Hitung total dokumen dari baris item dan diskon header.
     * Tiap item: ['qty' => ..., 'unit_price' => ..., 'discount' => ...].
     * PPN dihitung dari (subtotal - diskon header). Total tidak pernah negatif.
     *
     * @return array{subtotal: float, discount: float, tax: float, total: float}
     */
    public static function calculate(array $items, float $discount = 0, float $taxRate = self::TAX_RATE): array
    {
        if ($discount < 0) {
            throw new InvalidArgumentException('Diskon tidak boleh negatif.');
        }

        if ($taxRate < 0) {
            throw new InvalidArgumentException('Tarif PPN tidak boleh negatif.');
        }

        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += self::itemSubtotal(
                (float) ($item['qty'] ?? 0),
                (float) ($item['unit_price'] ?? 0),
                (float) ($item['discount'] ?? 0),
            );
        }

        $subtotal = round($subtotal, 2);
        $discount = min(round($discount, 2), $subtotal);
        $taxable = $subtotal - $discount;
        $tax = round($taxable * $taxRate, 2);
        $total = max(0.0, round($taxable + $tax, 2));

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
        ];
    }

    /**
     * Hitung ulang dan simpan subtotal, diskon, PPN, dan total dokumen
     * dari baris item yang sudah tersimpan. Dokumen memakai relasi items
     * dan kolom discount.
     */
    public static function recalculate(Model $document): void
    {
        $items = $document->items()->get()->map(fn ($item) => [
            'qty' => (float) $item->qty,
            'unit_price' => (float) $item->unit_price,
            'discount' => (float) $item->discount,
        ])->all();

        $totals = self::calculate($items, (float) $document->discount);

        $document->update($totals);
    }
}
