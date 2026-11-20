<?php

namespace Tests\Unit;

use App\Services\PurchaseCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PurchaseCalculatorTest extends TestCase
{
    public function test_subtotal_item_qty_kali_harga_kurang_diskon(): void
    {
        $this->assertSame(300000.0, PurchaseCalculator::itemSubtotal(20, 15000, 0));
        $this->assertSame(0.0, PurchaseCalculator::itemSubtotal(0, 15000));
    }

    public function test_subtotal_item_tidak_pernah_negatif(): void
    {
        $this->assertSame(0.0, PurchaseCalculator::itemSubtotal(1, 10000, 50000));
    }

    public function test_hitung_total_dengan_ppn_sebelas_persen(): void
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 20, 'unit_price' => 15000, 'discount' => 0],
            ['qty' => 10, 'unit_price' => 45000, 'discount' => 0],
        ]);

        $this->assertSame(750000.0, $totals['subtotal']);
        $this->assertSame(0.0, $totals['discount']);
        $this->assertSame(82500.0, $totals['tax']);
        $this->assertSame(832500.0, $totals['total']);
    }

    public function test_diskon_header_mengurangi_dasar_ppn(): void
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 2, 'unit_price' => 100000, 'discount' => 0],
        ], 50000);

        $this->assertSame(200000.0, $totals['subtotal']);
        $this->assertSame(50000.0, $totals['discount']);
        $this->assertSame(16500.0, $totals['tax']);
        $this->assertSame(166500.0, $totals['total']);
    }

    public function test_total_tidak_pernah_negatif_walau_diskon_besar(): void
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 1, 'unit_price' => 10000, 'discount' => 0],
        ], 50000);

        $this->assertSame(10000.0, $totals['discount']);
        $this->assertSame(0.0, $totals['tax']);
        $this->assertSame(0.0, $totals['total']);
    }

    public function test_pembulatan_dua_desimal(): void
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 3, 'unit_price' => 33333.33, 'discount' => 0],
        ]);

        $this->assertSame(99999.99, $totals['subtotal']);
        $this->assertSame(11000.0, $totals['tax']);
        $this->assertSame(110999.99, $totals['total']);
    }

    public function test_nilai_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PurchaseCalculator::itemSubtotal(-1, 10000);
    }

    public function test_diskon_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PurchaseCalculator::calculate([['qty' => 1, 'unit_price' => 10000]], -1000);
    }

    public function test_tarif_ppn_nol_menghasilkan_total_tanpa_pajak(): void
    {
        $totals = PurchaseCalculator::calculate([
            ['qty' => 1, 'unit_price' => 100000, 'discount' => 0],
        ], 0, 0);

        $this->assertSame(0.0, $totals['tax']);
        $this->assertSame(100000.0, $totals['total']);
    }
}
